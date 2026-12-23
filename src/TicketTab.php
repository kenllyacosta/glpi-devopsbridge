<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use CommonGLPI;
use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\NativeTemplateCatalog;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Work\RejectedRetry;
use RuntimeException;
use Session;
use Ticket;

final class TicketTab extends CommonGLPI
{
    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        return Session::getCurrentInterface() === 'central' && $item instanceof Ticket
            && Rights::allowed(Rights::VIEW) && $item->can($item->getID(), READ)
            ? self::createTabEntry(__('DevOps Bridge', 'devopsbridge'), icon: 'ti ti-git-branch') : '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if (!$item instanceof Ticket) {
            return false;
        }
        self::render((int) $item->getID());
        return true;
    }

    public static function ticket(int $id): Ticket
    {
        Session::checkValidSessionId();
        $ticket = new Ticket();
        if (Session::getCurrentInterface() !== 'central' || !Rights::allowed(Rights::VIEW) || $id < 1 || !$ticket->can($id, READ)) {
            throw new RuntimeException('Ticket integration is not accessible.');
        }
        return $ticket;
    }

    public static function statusLabel(string $state): string
    {
        return match ($state) {
            'ready' => __('Ready', 'devopsbridge'),
            'validating' => __('Validating', 'devopsbridge'),
            'sending' => __('Sending', 'devopsbridge'),
            'verifying' => __('Verifying', 'devopsbridge'),
            'completed' => __('Completed', 'devopsbridge'),
            'blocked' => __('Blocked', 'devopsbridge'),
            'uncertain' => __('Uncertain', 'devopsbridge'),
            'reconciling' => __('Reconciling', 'devopsbridge'),
            'idle' => __('No pending item', 'devopsbridge'),
            'lease_lost' => __('Lease changed', 'devopsbridge'),
            default => __('Unknown', 'devopsbridge'),
        };
    }

    /** @param list<array<string, string>> $draft
     * @param array<string, mixed>|null $preview
     */
    public static function render(
        int $ticketId,
        int $connectionId = 0,
        array $draft = [],
        ?array $preview = null,
        string $message = '',
        bool $append = false,
        array $fieldErrors = [],
    ): void {
        $ticket = self::ticket($ticketId);
        $entityId = (int) $ticket->fields['entities_id'];
        global $DB, $CFG_GLPI;
        $entity = new \Entity();
        $entityName = Session::haveAccessToEntity($entityId) && $entity->getFromDB($entityId)
            ? ($entity->fields['completename'] ?: '#' . $entityId) : '#' . $entityId;
        $connections = [0 => __('Select a connection', 'devopsbridge')];
        foreach (
            $DB->request(['SELECT' => ['id', 'name'], 'FROM' => ConnectionRecord::getTable(),
            'WHERE' => ['entities_id' => $entityId, 'is_active' => 1], 'ORDER' => ['name ASC']]) as $row
        ) {
            $connections[(int) $row['id']] = $row['name'];
        }
        $forms = [];
        $templateChoices = [0 => __('Select a Task template', 'devopsbridge')];
        $canCreate = false;
        $canAppend = false;
        $existingParent = null;
        $htmlFields = [];
        $draftData = ['rows' => [], 'revision' => '0', 'stale' => false];
        $destination = null;
        $readyPolicy = null;
        if ($connectionId > 0) {
            try {
                $policy = new TicketWorkPolicy($ticketId, $connectionId);
                $connection = $policy->connection();
                $catalog = $connection->cachedMetadata();
                if ($catalog === null) {
                    throw new RuntimeException('Provider metadata expired.');
                }
                $readyPolicy = $policy;
                $draftData = (new Persistence\NativeDraftStore($policy, $append))->load();
                if ($draft === []) {
                    $draft = $draftData['rows'];
                }
                $destination = ['organization' => $connection->fields['organization'], 'project' => $catalog['project']['name'],
                    'team' => $connection->fields['team'], 'area' => $connection->fields['area_path'],
                    'iteration' => $connection->fields['iteration_path']];
                $templateChoices += NativeTemplateCatalog::choices($policy);
                foreach (array_keys($catalog['selected_types']) as $type) {
                    $htmlFields[$type] = WorkItemHtml::references($catalog, $type);
                }
                $links = new \GlpiPlugin\Devopsbridge\Persistence\NativeLinkStore($policy->scope(), $policy->authorize(...));
                try {
                    $parent = $links->linkedParent();
                    $canAppend = !$links->hasPendingWork(true);
                    $existingParent = ['id' => $parent['identity']->remoteId, 'type' => $parent['identity']->type];
                } catch (RuntimeException) {
                    // A new original creation has no parent association yet.
                }
                if ($append && !$canAppend && $existingParent === null) {
                    throw new RuntimeException('A current linked parent and completed previous batches are required.');
                }
                $canCreate = !$append || $canAppend;
                if ($canCreate) {
                    $draft = WorkItemForm::initialDraft($draft, $append, $catalog, $connection->fields['parent_type'], $ticket->fields);
                    foreach ($draft as $index => $values) {
                        $type = !$append && $index === 0 ? $connection->fields['parent_type'] : $connection->fields['child_type'];
                        $defaults = ['System.AreaPath' => $connection->fields['area_path'],
                            'System.IterationPath' => $connection->fields['iteration_path']];
                        $forms[] = ['type' => $type, 'controls' => WorkItemForm::controls($catalog, $type, $values + $defaults)];
                    }
                } elseif ($message === '') {
                    $message = __('This ticket already has a saved operation for this connection.', 'devopsbridge');
                }
            } catch (ConnectionReadinessException $error) {
                $message = __($error->getMessage(), 'devopsbridge');
            } catch (RuntimeException) {
                $message = __('Ticket transfer is disabled, metadata has expired, or permission is missing.', 'devopsbridge')
                    . ' ' . __('Ask an administrator to review the connection.', 'devopsbridge');
            }
        }
        $operations = [];
        $existingForConnection = false;
        foreach (
            $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['tickets_id' => $ticketId, 'entities_id' => $entityId],
            'ORDER' => ['id DESC'], 'LIMIT' => 100]) as $operation
        ) {
            $existingForConnection = $existingForConnection || (int) $operation['connections_id'] === $connectionId;
            $record = new ConnectionRecord();
            $url = null;
            $root = (int) $operation['roots_id'] > 0 ? $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => [
                'id' => (int) $operation['roots_id'], 'entities_id' => $entityId, 'project_guid' => $operation['project_guid'],
            ]])->current() : null;
            if ($root && $root['provider'] === 'azure') {
                $url = new Connection($root['organization'], $root['project_guid']);
            } elseif ($record->getFromDB((int) $operation['connections_id']) && (int) $record->fields['entities_id'] === $entityId) {
                $metadata = $record->cachedMetadata();
                if (
                    $metadata !== null && hash_equals(
                        $operation['connection_fingerprint'],
                        hash('sha256', $record->fingerprint() . ':' . $metadata['snapshot'])
                    )
                ) {
                    $url = new Connection($record->fields['organization'], $operation['project_guid']);
                }
            }
            $nodes = [];
            foreach (
                $DB->request(['SELECT' => ['id', 'sequence', 'type', 'state', 'remote_id', 'last_code', 'attempts', 'retry_at'],
                'FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $operation['id']], 'ORDER' => ['sequence ASC']]) as $node
            ) {
                $nodes[] = $node + ['state_label' => self::statusLabel($node['state']),
                    'is_reference' => $operation['kind'] === 'append' && (int) $node['sequence'] === 0,
                    'retryable' => RejectedRetry::eligible(
                        $node['state'],
                        (int) $node['remote_id'],
                        (int) $node['attempts'],
                        (int) $node['retry_at'],
                        $node['last_code'],
                        time()
                    ),
                    'url' => $url !== null && (int) $node['remote_id'] > 0
                    ? $url->workItemWebUrl((int) $node['remote_id']) : null];
            }
            $operations[] = ['id' => (int) $operation['id'], 'connection' => (int) $operation['connections_id'], 'nodes' => $nodes,
                'incomplete' => count(array_filter($nodes, static fn($node) => $node['state'] !== 'completed')) > 0,
                'can_process' => $readyPolicy !== null && (int) $operation['connections_id'] === $connectionId
                    && Rights::allowed(Rights::CREATE) && (int) $operation['users_id'] === (int) Session::getLoginUserID(),
                'progress' => Work\OperationProgress::summarize($nodes, $operation['kind'] === 'append'),
                'autorun' => $readyPolicy !== null && (int) $operation['connections_id'] === $connectionId
                    && isset($_SESSION['devopsbridge_runs'][(int) $operation['id']])
                    && NativeTicketFlow::takeAutostart($readyPolicy, (int) $operation['id']),
                'pending' => count(array_filter($nodes, static fn($node) => in_array(
                    $node['state'],
                    ['ready', 'validating', 'sending', 'verifying', 'reconciling'],
                    true
                ))) > 0,
                'uncertain' => count(array_filter($nodes, static fn($node) => $node['state'] === 'uncertain')) > 0];
        }
        if ($existingForConnection && !$append) {
            $canCreate = false;
            $forms = [];
            $message = $message === '' ? __('This ticket already has a saved operation for this connection.', 'devopsbridge') : $message;
        }
        if (
            !$append && $connectionId > 0 && count($DB->request(['FROM' => \GlpiPlugin\Devopsbridge\Persistence\LinkSchema::GUARDS,
            'WHERE' => ['tickets_id' => $ticketId, 'entities_id' => $entityId, 'connections_id' => $connectionId]])) > 0
        ) {
            $canCreate = false;
            $forms = [];
        }
        TemplateRenderer::getInstance()->display('@devopsbridge/ticket.html.twig', [
            'ticket_entity' => $entityName,
            'transfer_readiness' => TicketTransferReadiness::inspect($ticketId, $connectionId),
            'flow_endpoint' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/ticket-flow.php',
            'flow_actor' => (int) Session::getLoginUserID(), 'draft_revision' => $draftData['revision'],
            'draft_restored' => $draftData['rows'] !== [], 'draft_stale' => $draftData['stale'],
            'destination' => $destination, 'field_errors' => $fieldErrors,
            'dashboard_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/dashboard.php?entities_id='
                . (int) $ticket->fields['entities_id'] . '&connections_id=' . $connectionId,
            'target' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/ticket.php', 'ticket_id' => $ticketId,
            'connections' => $connections, 'connection_id' => $connectionId, 'forms' => $forms, 'can_create' => $canCreate,
            'preview' => $preview, 'message' => $message, 'operations' => $operations, 'html_fields' => $htmlFields,
            'task_templates' => $templateChoices, 'can_manage_templates' => Rights::allowed(Rights::CATALOG),
            'templates_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/templates.php',
            'is_append' => $append, 'can_append' => $canAppend, 'existing_parent' => $existingParent,
            'append_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/ticket.php?tickets_id=' . $ticketId
                . '&connections_id=' . $connectionId . '&batch_mode=append',
            'links_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/links.php?tickets_id=' . $ticketId
                . '&connections_id=' . $connectionId,
            'authorization_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/authorization.php',
            'observations_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/observe.php?tickets_id=' . $ticketId
                . '&connections_id=' . $connectionId,
            'delivery_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/delivery.php?tickets_id=' . $ticketId
                . '&connections_id=' . $connectionId,
        ]);
    }
}
