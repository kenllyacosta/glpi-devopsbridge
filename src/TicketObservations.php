<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\NativeObservationStore;
use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use Html;
use RuntimeException;
use Session;

/** Cached facts require VIEW; refreshing them additionally requires the independent SYNC policy. */
final class TicketObservations
{
    public static function render(int $ticketId, int $connectionId, string $message = ''): void
    {
        $ticket = TicketAccess::check($ticketId);
        $entity = (int) $ticket->fields['entities_id'];
        global $DB, $CFG_GLPI;
        $connections = [0 => __('Select a connection', 'devopsbridge')];
        foreach (
            $DB->request(['SELECT' => ['id', 'name'], 'FROM' => ConnectionRecord::getTable(),
            'WHERE' => ['entities_id' => $entity], 'ORDER' => ['name ASC'], 'LIMIT' => 100]) as $row
        ) {
            $connections[(int) $row['id']] = $row['name'];
        }
        $canRefresh = false;
        $snapshot = null;
        $history = [];
        try {
            $policy = new TicketSyncPolicy($ticketId, $connectionId);
            $policy->authorize();
            $canRefresh = true;
        } catch (RuntimeException) {
            // Viewing retained observations never grants credentials or a refresh capability.
        }
        if ($connectionId > 0 && isset($connections[$connectionId])) {
            try {
                $guard = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['tickets_id' => $ticketId,
                    'entities_id' => $entity, 'connections_id' => $connectionId, 'state' => 'linked']])->current();
                if ($guard) {
                    $scope = new WorkScope(
                        $entity,
                        $connectionId,
                        $ticketId,
                        (int) Session::getLoginUserID(),
                        $guard['project_guid'],
                        str_repeat('0', 64)
                    );
                    $store = new NativeObservationStore($scope, static function () use ($ticketId): void {
                        TicketAccess::check($ticketId);
                    });
                    $cached = $store->current((int) $guard['roots_id']);
                    if ($cached) {
                        $root = $DB->request(['FROM' => LinkSchema::ROOTS,
                            'WHERE' => ['id' => (int) $guard['roots_id'], 'entities_id' => $entity]])->current();
                        if (!$root) {
                            throw new RuntimeException('Observation origin is unavailable.');
                        }
                        $url = new Connection($root['organization'], $root['project_guid']);
                        $observation = $cached['observation'];
                        $children = [];
                        foreach ($observation->children as $child) {
                            $children[] = $child->data() + ['url' => $url->workItemWebUrl($child->id)];
                        }
                        $snapshot = ['parent' => $observation->parent->data() + ['url' => $url->workItemWebUrl($observation->parent->id)],
                            'children' => $children, 'progress' => $observation->progress($cached['process']->completedStates()),
                            'checked_at' => self::timeLabel($cached['checked_at'])];
                    }
                    if (Rights::allowed(Rights::HISTORY)) {
                        foreach ($store->history() as $row) {
                            $history[] = $row + ['time_label' => self::timeLabel((int) $row['checked_at'])];
                        }
                    }
                }
            } catch (\Throwable) {
                $message = __('The saved observation requires review.', 'devopsbridge');
            }
        }
        TicketAccess::check($ticketId);
        $root = ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/';
        TemplateRenderer::getInstance()->display('@devopsbridge/observations.html.twig', [
            'target' => $root . 'observe.php', 'ticket_id' => $ticketId, 'connection_id' => $connectionId,
            'connections' => $connections, 'can_refresh' => $canRefresh, 'snapshot' => $snapshot,
            'history' => $history, 'message' => $message,
            'ticket_url' => $root . 'ticket.php?tickets_id=' . $ticketId . '&connections_id=' . $connectionId,
        ]);
    }

    private static function timeLabel(int $time): string
    {
        return Html::convDateTime(gmdate('Y-m-d H:i:s', $time)) . ' UTC';
    }
}
