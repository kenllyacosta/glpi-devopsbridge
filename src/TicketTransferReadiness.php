<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use Session;

/** Local guidance only. Submission always revalidates TicketWorkPolicy. */
final class TicketTransferReadiness
{
    /** @return list<array{key: string, label: string, ready: bool, hint: string}> */
    public static function inspect(int $ticketId, int $connectionId): array
    {
        $ticket = TicketAccess::check($ticketId);
        if ($connectionId < 1) {
            return [];
        }
        $connection = new ConnectionRecord();
        if (
            !$connection->getFromDBByCrit(['id' => $connectionId, 'entities_id' => (int) $ticket->fields['entities_id']])
            || (int) $connection->fields['entities_id'] !== (int) $ticket->fields['entities_id']
        ) {
            return [];
        }
        $catalog = $connection->cachedMetadata();
        $checks = [
            ['permissions', __('Ticket and creation permissions', 'devopsbridge'),
                Rights::allowed(Rights::CREATE) && $ticket->can($ticketId, UPDATE) && !(int) $ticket->fields['is_deleted'],
                __('Ask an administrator for ticket update and plugin creation permissions.', 'devopsbridge')],
            ['active', __('Active connection', 'devopsbridge'), (int) $connection->fields['is_active'] === 1,
                __('Ask an administrator to activate and save this connection.', 'devopsbridge')],
            ['transfer', __('Approved ticket transfers enabled', 'devopsbridge'),
                (int) $connection->fields['allow_ticket_transfer'] === 1,
                __('Ask an administrator to enable approved ticket transfers for this connection.', 'devopsbridge')],
            ['metadata', __('Current project metadata', 'devopsbridge'), $catalog !== null,
                __('Ask an administrator to import project metadata or check automatic refresh.', 'devopsbridge')],
            ['types', __('Configured work item types available', 'devopsbridge'),
                (bool) ($catalog['parent_supported'] ?? false) && (bool) ($catalog['child_supported'] ?? false),
                __('Import current metadata and check the configured parent and Task types.', 'devopsbridge')],
        ];
        return array_map(static fn(array $check): array => [
            'key' => $check[0], 'label' => $check[1], 'ready' => $check[2], 'hint' => $check[2] ? '' : $check[3],
        ], $checks);
    }
}
