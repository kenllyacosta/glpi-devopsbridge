<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use GlpiPlugin\Devopsbridge\Persistence\NativeWorkStore;
use GlpiPlugin\Devopsbridge\Persistence\NativeTemplateCatalog;
use GlpiPlugin\Devopsbridge\Persistence\NativeLinkStore;
use GlpiPlugin\Devopsbridge\Links\ExistingParent;
use GlpiPlugin\Devopsbridge\TicketTab;
use GlpiPlugin\Devopsbridge\TicketWorkPolicy;
use GlpiPlugin\Devopsbridge\WorkItemForm;
use GlpiPlugin\Devopsbridge\WorkItemHtml;
use GlpiPlugin\Devopsbridge\Work\WorkItemDraft;
use GlpiPlugin\Devopsbridge\Work\WorkItemProcessor;
use GlpiPlugin\Devopsbridge\NativeTicketFlow;
use GlpiPlugin\Devopsbridge\Persistence\NativeDraftStore;
use GlpiPlugin\Devopsbridge\Work\FieldValidationException;

if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::VIEW, READ);
if (!Plugin::isPluginActive('devopsbridge')) {
    http_response_code(404);
    exit;
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576) {
    http_response_code(413);
    exit;
}
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$ticketId = filter_var($input['tickets_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$connectionId = filter_var($input['connections_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($ticketId === false || $connectionId === false) {
    http_response_code(400);
    exit;
}
$batchMode = $input['batch_mode'] ?? 'create';
if (!in_array($batchMode, ['create', 'append'], true)) {
    http_response_code(400);
    exit;
}
$append = $batchMode === 'append';
try {
    TicketTab::ticket($ticketId);
} catch (RuntimeException) {
    http_response_code(403);
    exit;
}
$draft = [];
$preview = null;
$message = '';
$fieldErrors = [];
$redirect = false;
foreach ($_SESSION['devopsbridge_drafts'] ?? [] as $token => $entry) {
    if (($entry['expires'] ?? 0) < time()) {
        unset($_SESSION['devopsbridge_drafts'][$token]);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quota = $_SESSION['devopsbridge_ticket_quota'] ?? ['reset' => 0, 'count' => 0];
    if ($quota['reset'] <= time()) {
        $quota = ['reset' => time() + 60, 'count' => 0];
    }
    if ($quota['count'] >= 20) {
        http_response_code(429);
        header('Retry-After: ' . max(1, $quota['reset'] - time()));
        exit;
    }
    ++$quota['count'];
    $_SESSION['devopsbridge_ticket_quota'] = $quota;
    try {
        $policy = new TicketWorkPolicy($ticketId, $connectionId);
        $scope = $policy->scope();
        $connection = $policy->connection();
        $draftStore = new NativeDraftStore($policy, $append);
        $draftRevision = isset($input['draft_revision']) ? NativeDraftStore::validateRevision($input['draft_revision']) : null;
        $action = $input['action'] ?? '';
        if (in_array($action, ['add_task', 'preview', 'apply_template'], true) || isset($input['remove_task'])) {
            $draft = WorkItemForm::rows($input['draft'] ?? null);
            if ($action === 'apply_template') {
                $templateId = filter_var($input['template_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($templateId === false) {
                    throw new InvalidArgumentException('Select an accessible template.');
                }
                $draft = NativeTemplateCatalog::append($templateId, $policy, $draft, $append);
                $message = __('Template Tasks added. Review and edit them before approval.', 'devopsbridge');
            } elseif ($action === 'add_task' && count($draft) < ($append ? 50 : 51)) {
                $draft[] = [];
            } elseif (isset($input['remove_task'])) {
                $remove = filter_var($input['remove_task'], FILTER_VALIDATE_INT, ['options' => ['min_range' => $append ? 0 : 1]]);
                if ($remove !== false && isset($draft[$remove]) && (!$append || count($draft) > 1)) {
                    array_splice($draft, $remove, 1);
                }
            } elseif ($action === 'preview') {
                $catalog = $connection->cachedMetadata();
                if ($catalog === null) {
                    throw new RuntimeException('Provider metadata is unavailable.');
                }
                foreach ($draft as $index => $fields) {
                    $type = !$append && $index === 0 ? $connection->fields['parent_type'] : $connection->fields['child_type'];
                    $draft[$index] = WorkItemHtml::normalize($catalog, $type, $fields);
                }
                if ($draftRevision !== null) {
                    $draftRevision = $draftStore->save($draft, $draftRevision);
                }
                $parent = null;
                if ($append) {
                    $links = new NativeLinkStore($scope, $policy->authorize(...));
                    $target = $links->linkedParent();
                    if ($links->hasPendingWork(true)) {
                        throw new RuntimeException('Resolve the previous incomplete batch first.');
                    }
                    $read = $connection->gatewayForTicket($policy)->get($target['identity']->remoteId);
                    $reference = new ExistingParent($target['root_id'], $target['identity'], $read);
                    $parent = ['root_id' => $reference->rootId, 'remote_id' => $reference->identity->remoteId,
                        'type' => $reference->identity->type, 'revision' => $reference->revision, 'version' => $target['version']];
                }
                $approved = $append ? WorkItemDraft::approveTasks($connection->cachedMetadata(), $draft)
                    : WorkItemDraft::approve($connection->cachedMetadata(), $draft);
                $nonce = bin2hex(random_bytes(16));
                $key = new GLPIKey();
                if ($key->get() === null) {
                    throw new RuntimeException('Encryption is unavailable.');
                }
                $plain = json_encode($approved, JSON_THROW_ON_ERROR);
                $cipher = $key->encrypt($plain);
                if ($cipher === '' || hash_equals($plain, $cipher)) {
                    throw new RuntimeException('Approval encryption failed.');
                }
                unset($plain);
                // Bound, encrypted, short-lived server-side approval; no hidden client payload is trusted.
                $_SESSION['devopsbridge_drafts'] = array_slice($_SESSION['devopsbridge_drafts'] ?? [], -1, null, true);
                $_SESSION['devopsbridge_drafts'][$nonce] = ['expires' => time() + 600, 'scope' => $scope->criteria(),
                    'payload' => $cipher, 'kind' => $batchMode, 'parent' => $parent, 'draft_revision' => $draftRevision];
                $preview = ['nonce' => $nonce, 'items' => $approved, 'parent' => $parent];
            }
            if ($action !== 'preview' && $draftRevision !== null) {
                $draftStore->save($draft, $draftRevision);
            }
        } elseif ($action === 'confirm') {
            $token = $input['approval'] ?? '';
            if (!is_string($token) || !preg_match('/\A[a-f0-9]{32}\z/D', $token) || ($input['approved_transfer'] ?? '') !== '1') {
                throw new RuntimeException('Explicit transfer approval is required.');
            }
            $entry = $_SESSION['devopsbridge_drafts'][$token] ?? null;
            if (
                !is_array($entry) || $entry['scope'] !== $scope->criteria() || $entry['expires'] < time()
                || ($entry['kind'] ?? 'create') !== $batchMode
            ) {
                throw new RuntimeException('Approval is no longer valid.');
            }
            if (isset($entry['draft_revision']) && $draftStore->load()['revision'] !== $entry['draft_revision']) {
                throw new RuntimeException('Draft changed after preview. Review it again.');
            }
            $key = new GLPIKey();
            if ($key->get() === null) {
                throw new RuntimeException('Encryption is unavailable.');
            }
            $plain = $key->decrypt($entry['payload']);
            if (!is_string($plain) || hash_equals($plain, $entry['payload'])) {
                throw new RuntimeException('Approval decryption failed.');
            }
            $approved = json_decode($plain, true, 32, JSON_THROW_ON_ERROR);
            $store = new NativeWorkStore($scope, $policy->authorize(...));
            if ($append) {
                $links = new NativeLinkStore($scope, $policy->authorize(...));
                $target = $links->linkedParent();
                $saved = $entry['parent'] ?? null;
                if (
                    !is_array($saved) || $target['root_id'] !== $saved['root_id'] || $target['version'] !== $saved['version']
                    || $target['identity']->remoteId !== $saved['remote_id'] || $target['identity']->type !== $saved['type']
                ) {
                    throw new RuntimeException('The approved parent association changed.');
                }
                $read = $connection->gatewayForTicket($policy)->get($target['identity']->remoteId);
                $parent = new ExistingParent($target['root_id'], $target['identity'], $read);
                if ($parent->revision !== $saved['revision']) {
                    throw new RuntimeException('The existing parent changed after preview.');
                }
                $operationId = $store->enqueueAppend($parent, $approved, hash('sha256', $token), $saved['version']);
            } else {
                $operationId = $store->enqueue($approved);
            }
            NativeTicketFlow::enroll($policy, $operationId, true);
            if (isset($entry['draft_revision'])) {
                try {
                    $draftStore->discard($entry['draft_revision']);
                } catch (RuntimeException) {
                    // The approved operation is durable; preserve any concurrently edited private draft.
                }
            }
            unset($_SESSION['devopsbridge_drafts'][$token]);
            $message = __('Creation approved. Processing continues below while this page is open.', 'devopsbridge');
            $redirect = true;
        } elseif (in_array($action, ['advance', 'reconcile', 'retry_rejected'], true)) {
            $operation = filter_var($input['operations_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($operation === false) {
                throw new InvalidArgumentException('Invalid operation.');
            }
            $store = new NativeWorkStore($scope, $policy->authorize(...));
            if ($action === 'retry_rejected') {
                $node = filter_var($input['nodes_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($node === false || ($input['confirmed_retry'] ?? '') !== '1') {
                    throw new InvalidArgumentException('Explicit retry confirmation is required.');
                }
                $store->retryRejected($operation, $node);
                $message = __('Rejected item ready. Process the same approved fields below.', 'devopsbridge');
                $redirect = true;
            } else {
                $processor = new WorkItemProcessor($store, $connection->gatewayForTicket($policy), $policy->authorize(...));
                $result = $action === 'advance' ? $processor->advance($operation) : $processor->reconcile($operation);
                $message = __('Operation result', 'devopsbridge') . ': ' . TicketTab::statusLabel($result->status)
                    . ($result->code === '' ? '' : ' (' . $result->code . ')');
                $redirect = true;
            }
        } else {
            throw new InvalidArgumentException('Unknown action.');
        }
    } catch (Throwable $error) {
        http_response_code(400);
        if ($error instanceof FieldValidationException) {
            $fieldErrors[$error->row][$error->reference] = __($error->getMessage(), 'devopsbridge');
        }
        $message = $error instanceof InvalidArgumentException
            && $error->getCode() === GlpiPlugin\Devopsbridge\Work\WorkItemFields::DESCRIPTION_REQUIRED
            ? __('Description') . ': ' . __('Required', 'devopsbridge')
            : __('The operation could not proceed. Review permissions, connection policy and required fields.', 'devopsbridge')
                . ' ' . __('Reconcile uncertain results before retrying.', 'devopsbridge');
    }
}
// Do not let a browser refresh repeat confirm/process/reconcile/retry POST actions.
// Native redirects throw and must remain outside the operation exception handler.
if ($redirect) {
    global $CFG_GLPI;
    Session::addMessageAfterRedirect($message);
    Html::redirect(($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/ticket.php?tickets_id='
        . $ticketId . '&connections_id=' . $connectionId . '&batch_mode=' . $batchMode);
}
Html::header(__('DevOps Bridge', 'devopsbridge'), $_SERVER['PHP_SELF'], 'helpdesk', 'ticket');
TicketTab::render($ticketId, $connectionId, $draft, $preview, $message, $append, $fieldErrors);
Html::footer();
