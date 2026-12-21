<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use Glpi\Application\View\TemplateRenderer;
use RuntimeException;

/** Interactive response only; never caches or logs remote delivery payloads. */
final class TicketDeliveries
{
    /** @param array<string,mixed>|null $report */
    public static function render(int $ticketId, int $connectionId, ?array $report = null, string $message = ''): void
    {
        $ticket = TicketAccess::check($ticketId);
        global $DB, $CFG_GLPI;
        $connections = [0 => __('Select a connection', 'devopsbridge')];
        foreach (
            $DB->request(['SELECT' => ['id', 'name'], 'FROM' => ConnectionRecord::getTable(),
            'WHERE' => ['entities_id' => (int) $ticket->fields['entities_id']], 'ORDER' => ['name ASC'], 'LIMIT' => 100]) as $row
        ) {
            $connections[(int) $row['id']] = $row['name'];
        }
        $canRefresh = false;
        try {
            $policy = new TicketSyncPolicy($ticketId, $connectionId);
            $target = $policy->target();
            if (
                $report !== null && ($report['context'] ?? null) !== [
                'scope' => $policy->scope()->criteria(), 'root_id' => $target['root_id'], 'version' => $target['version'],
                ]
            ) {
                throw new RuntimeException('The delivery result requires review.');
            }
            $canRefresh = true;
        } catch (RuntimeException) {
            $report = null;
        }
        $base = ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/';
        if ($report !== null) {
            unset($report['context']);
        }
        TicketAccess::check($ticketId);
        TemplateRenderer::getInstance()->display('@devopsbridge/delivery.html.twig', [
            'target' => $base . 'delivery.php', 'ticket_id' => $ticketId, 'connection_id' => $connectionId,
            'connections' => $connections, 'can_refresh' => $canRefresh, 'report' => $report, 'message' => $message,
            'ticket_url' => $base . 'ticket.php?tickets_id=' . $ticketId . '&connections_id=' . $connectionId,
        ]);
    }
}
