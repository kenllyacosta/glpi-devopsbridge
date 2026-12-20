<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use GlpiPlugin\Devopsbridge\Links\RemoteRoot;
use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\NativeLinkStore;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TicketLinkPolicy;
use GlpiPlugin\Devopsbridge\TicketLinks;
use GlpiPlugin\Devopsbridge\TicketTab;

if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
Session::checkRight(Rights::VIEW, READ);
if (!Plugin::isPluginActive('devopsbridge')) {
    http_response_code(404);
    exit;
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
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
try {
    TicketTab::ticket($ticketId);
} catch (RuntimeException) {
    http_response_code(403);
    exit;
}
$preview = null;
$message = '';
$redirect = false;
foreach ($_SESSION['devopsbridge_link_previews'] ?? [] as $token => $entry) {
    if (($entry['expires'] ?? 0) < time()) {
        unset($_SESSION['devopsbridge_link_previews'][$token]);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quota = $_SESSION['devopsbridge_link_quota'] ?? ['reset' => 0, 'count' => 0];
    if ($quota['reset'] <= time()) {
        $quota = ['reset' => time() + 60, 'count' => 0];
    }
    if ($quota['count'] >= 20) {
        http_response_code(429);
        header('Retry-After: ' . max(1, $quota['reset'] - time()));
        exit;
    }
    ++$quota['count'];
    $_SESSION['devopsbridge_link_quota'] = $quota;
    try {
        $action = $input['action'] ?? '';
        $policy = new TicketLinkPolicy($ticketId, $connectionId, $action === 'unlink');
        $scope = $policy->scope();
        $store = new NativeLinkStore($scope, $policy->authorize(...));
        if ($action === 'unlink') {
            $version = filter_var($input['version'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($version === false || ($input['confirmed_unlink'] ?? '') !== '1') {
                throw new RuntimeException('Explicit unlink confirmation is required.');
            }
            $store->unlink($version);
            $message = __('Local association removed. Azure DevOps was not changed.', 'devopsbridge');
            $redirect = true;
        } elseif (in_array($action, ['preview_link', 'confirm_link'], true)) {
            $connection = $policy->connection();
            $entry = null;
            if ($action === 'confirm_link') {
                $token = $input['approval'] ?? '';
                if (
                    !is_string($token) || !preg_match('/\A[a-f0-9]{32}\z/D', $token)
                    || ($input['confirmed_link'] ?? '') !== '1'
                ) {
                    throw new RuntimeException('Explicit link confirmation is required.');
                }
                $entry = $_SESSION['devopsbridge_link_previews'][$token] ?? null;
                if (!is_array($entry) || $entry['expires'] < time() || $entry['scope'] !== $scope->criteria()) {
                    throw new RuntimeException('The link preview expired or changed scope.');
                }
                $remoteId = $entry['remote_id'];
            } else {
                $remoteId = filter_var(
                    $input['remote_id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
                );
                if ($remoteId === false) {
                    throw new InvalidArgumentException('Invalid work item ID.');
                }
            }
            $rootIdentity = new RemoteRoot(
                'azure',
                strtolower($connection->fields['organization']),
                $scope->projectGuid,
                $remoteId,
                $scope->entityId,
                $connection->fields['parent_type']
            );
            global $DB;
            $knownRoot = $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => $rootIdentity->identity()])->current();
            if ($knownRoot && (int) $knownRoot['entities_id'] !== $scope->entityId) {
                throw new RuntimeException('The work item is outside this entity.');
            }
            $guard = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => [
                'tickets_id' => $ticketId, 'connections_id' => $connectionId, 'entities_id' => $scope->entityId,
            ]])->current();
            if ($guard && $guard['state'] !== 'detached') {
                throw new RuntimeException('An existing creation or association requires review.');
            }
            $item = $connection->readerForTicket($policy)->get($remoteId);
            if ($item->type !== $connection->fields['parent_type']) {
                throw new RuntimeException('The work item is not the configured parent type.');
            }
            $snapshot = WorkItemSnapshot::fromRemote($item);
            if ($action === 'confirm_link') {
                if ($entry['revision'] !== $item->revision || $entry['version'] !== ($guard ? (int) $guard['version'] : 0)) {
                    throw new RuntimeException('The preview changed; review it again.');
                }
                $store->link($rootIdentity, $snapshot, $entry['version']);
                unset($_SESSION['devopsbridge_link_previews'][$token]);
                $message = __('Existing Work Item linked. No ticket content was sent to Azure DevOps.', 'devopsbridge');
                $redirect = true;
            } else {
                $token = bin2hex(random_bytes(16));
                $_SESSION['devopsbridge_link_previews'] = array_slice($_SESSION['devopsbridge_link_previews'] ?? [], -1, null, true);
                // Only identity/revision/scope are retained; the incoming title/state are rendered now, never stored in session.
                $_SESSION['devopsbridge_link_previews'][$token] = ['expires' => time() + 600,
                    'scope' => $scope->criteria(), 'remote_id' => $remoteId, 'revision' => $item->revision,
                    'version' => $guard ? (int) $guard['version'] : 0];
                $preview = ['nonce' => $token, 'id' => $remoteId, 'type' => $item->type,
                    'title' => $snapshot->title, 'state' => $snapshot->state];
            }
        } else {
            throw new InvalidArgumentException('Unknown action.');
        }
    } catch (Throwable) {
        http_response_code(400);
        $message = __('The association could not proceed. Review permissions, connection metadata and pending operations.', 'devopsbridge');
    }
}
if ($redirect) {
    global $CFG_GLPI;
    Session::addMessageAfterRedirect($message);
    Html::redirect(($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/links.php?tickets_id='
        . $ticketId . '&connections_id=' . $connectionId);
}
Html::header(__('DevOps Bridge', 'devopsbridge'), $_SERVER['PHP_SELF'], 'helpdesk', 'ticket');
TicketLinks::render($ticketId, $connectionId, $preview, $message);
Html::footer();
