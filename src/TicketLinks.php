<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use GLPIKey;
use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use RuntimeException;
use Session;

final class TicketLinks
{
    /** @param array<string, mixed>|null $preview */
    public static function render(int $ticketId, int $connectionId, ?array $preview, string $message): void
    {
        $ticket = TicketTab::ticket($ticketId);
        $entity = (int) $ticket->fields['entities_id'];
        global $DB, $CFG_GLPI;
        $connections = [0 => __('Select a connection', 'devopsbridge')];
        foreach (
            $DB->request(['SELECT' => ['id', 'name'], 'FROM' => ConnectionRecord::getTable(),
            'WHERE' => ['entities_id' => $entity], 'ORDER' => ['name ASC']]) as $row
        ) {
            $connections[(int) $row['id']] = $row['name'];
        }
        $links = [];
        foreach (
            $DB->request(['FROM' => LinkSchema::GUARDS,
            'WHERE' => ['tickets_id' => $ticketId, 'entities_id' => $entity], 'LIMIT' => 100]) as $guard
        ) {
            $id = (int) $guard['connections_id'];
            $connections[$id] ??= __('Unavailable connection', 'devopsbridge') . ' #' . $id;
            $item = null;
            if ($guard['state'] === 'linked') {
                $root = $DB->request(['FROM' => LinkSchema::ROOTS,
                    'WHERE' => ['id' => (int) $guard['roots_id'], 'entities_id' => $entity]])->current();
                if ($root && $root['provider'] === 'azure') {
                    $title = '';
                    $state = '';
                    try {
                        $key = new GLPIKey();
                        if ($key->get() === null) {
                            throw new RuntimeException('Encryption key is unavailable.');
                        }
                        $plain = $key->decrypt($root['payload']);
                        if (!is_string($plain) || strlen($plain) > 16384 || hash_equals($plain, $root['payload'])) {
                            throw new RuntimeException('Snapshot is unavailable.');
                        }
                        $data = json_decode($plain, true, 8, JSON_THROW_ON_ERROR);
                        $snapshot = new WorkItemSnapshot((int) $data['revision'], $data['title'], $data['state']);
                        $title = $snapshot->title;
                        $state = $snapshot->state;
                    } catch (\Throwable) {
                        // Navigation remains available; never display encrypted bytes or provider diagnostics.
                    }
                    $item = ['id' => (int) $root['remote_id'], 'type' => $root['remote_type'],
                        'title' => $title, 'state' => $state,
                        'url' => (new Connection($root['organization'], $root['project_guid']))->workItemWebUrl((int) $root['remote_id'])];
                }
            }
            $links[] = ['connection' => $id, 'name' => $connections[$id], 'state' => $guard['state'],
                'version' => (int) $guard['version'], 'item' => $item,
                'can_unlink' => $item !== null && Rights::allowed(Rights::UNLINK) && $ticket->can($ticketId, UPDATE)];
        }
        $canLink = false;
        if ($connectionId > 0) {
            try {
                (new TicketLinkPolicy($ticketId, $connectionId))->authorize();
                $guard = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => [
                    'tickets_id' => $ticketId, 'entities_id' => $entity, 'connections_id' => $connectionId,
                ]])->current();
                $canLink = !$guard || $guard['state'] === 'detached';
            } catch (RuntimeException) {
                // UI affordances do not grant permission; POST repeats the full native policy.
            }
        }
        TemplateRenderer::getInstance()->display('@devopsbridge/ticket_links.html.twig', [
            'target' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/links.php',
            'ticket_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/ticket.php?tickets_id=' . $ticketId,
            'ticket_id' => $ticketId, 'connection_id' => $connectionId, 'connections' => $connections,
            'links' => $links, 'can_link' => $canLink, 'preview' => $preview, 'message' => $message,
        ]);
    }
}
