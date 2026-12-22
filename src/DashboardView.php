<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use DateTimeImmutable;
use DateTimeZone;
use Entity;
use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Devopsbridge\Dashboard\Metrics;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\NativeObservationStore;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use RuntimeException;
use Session;
use Ticket;

/** Bounded local dashboard; item authorization precedes aggregation and is rechecked on return. */
final class DashboardView
{
    /** @param array<string,mixed> $input */
    public static function render(array $input): void
    {
        $actor = ActorAccess::check();
        $entity = self::integer($input['entities_id'] ?? Session::getActiveEntity(), 0);
        $connectionId = self::integer($input['connections_id'] ?? 0, 0);
        $projectGuid = $input['project_guid'] ?? '';
        if (
            !is_string($projectGuid) || ($projectGuid !== ''
            && !preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/', $projectGuid))
        ) {
            throw new RuntimeException('Invalid dashboard project.');
        }
        if ($connectionId === 0 && $projectGuid !== '') {
            throw new RuntimeException('Select a dashboard connection first.');
        }
        if (!Session::haveAccessToEntity($entity)) {
            throw new RuntimeException('Dashboard entity access denied.');
        }
        global $DB, $CFG_GLPI;
        $entities = [];
        foreach (
            $DB->request(['SELECT' => ['id', 'completename'], 'FROM' => Entity::getTable(),
            'WHERE' => ['id' => Session::getActiveEntities()], 'ORDER' => ['completename ASC']]) as $row
        ) {
            $entities[(int) $row['id']] = $row['completename'];
        }
        $connections = [0 => __('Select a connection', 'devopsbridge')];
        foreach (
            $DB->request(['SELECT' => ['id', 'name'], 'FROM' => ConnectionRecord::getTable(),
            'WHERE' => ['entities_id' => $entity], 'ORDER' => ['name ASC'], 'LIMIT' => 101]) as $row
        ) {
            $connections[(int) $row['id']] = $row['name'];
        }
        if (count($connections) > 101) {
            throw new RuntimeException('Dashboard selection requires review.');
        }
        $from = self::date($input['from'] ?? gmdate('Y-m-d', time() - 6 * 86400));
        $to = self::date($input['to'] ?? gmdate('Y-m-d')) + 86399;
        if ($from > $to || $to - $from > 366 * 86400 || $to > time() + 86400) {
            throw new RuntimeException('Invalid dashboard period.');
        }
        $report = null;
        $connection = new ConnectionRecord();
        $identity = null;
        $projects = ['' => __('All recorded projects', 'devopsbridge')];
        if ($connectionId > 0) {
            if (
                !isset($connections[$connectionId]) || !$connection->getFromDB($connectionId)
                || (int) $connection->fields['entities_id'] !== $entity
            ) {
                throw new RuntimeException('Dashboard connection access denied.');
            }
            $identity = [$connection->fields['entities_id'], $connection->fields['organization'], $connection->fields['project']];
            $collected = self::collect($entity, $connectionId, $actor, $from, $to, $projectGuid);
            $report = $collected['metrics'];
            foreach ($collected['projects'] as $guid) {
                $projects[$guid] = $guid;
            }
        }
        ActorAccess::check();
        if (!Session::haveAccessToEntity($entity)) {
            throw new RuntimeException('Dashboard entity access changed.');
        }
        $entities = array_intersect_key($entities, array_fill_keys(Session::getActiveEntities(), true));
        if (
            $identity !== null && (!$connection->getFromDB($connectionId)
            || [$connection->fields['entities_id'], $connection->fields['organization'], $connection->fields['project']] !== $identity)
        ) {
            throw new RuntimeException('Dashboard connection changed.');
        }
        TemplateRenderer::getInstance()->display('@devopsbridge/dashboard.html.twig', [
            'target' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/dashboard.php',
            'entities' => $entities, 'entity_id' => $entity, 'connections' => $connections, 'connection_id' => $connectionId,
            'from' => gmdate('Y-m-d', $from), 'to' => gmdate('Y-m-d', $to), 'report' => $report,
            'project' => $connectionId > 0 ? $connection->fields['project'] : '',
            'projects' => $projects, 'project_guid' => $projectGuid,
            'connection_active' => $connectionId > 0 && (int) $connection->fields['is_active'] === 1,
            'generated_at' => gmdate('Y-m-d H:i:s') . ' UTC',
        ]);
    }

    /** @return array{metrics:array<string,int|float|null>,projects:list<string>} */
    private static function collect(int $entity, int $connectionId, int $actor, int $from, int $to, string $projectGuid): array
    {
        global $DB;
        $visibility = Ticket::getCriteriaFromProfile();
        if (!Session::haveRight(Ticket::$rightname, Ticket::READALL) && empty($visibility['WHERE'])) {
            if ($projectGuid !== '') {
                throw new RuntimeException('Dashboard project is unavailable.');
            }
            return ['metrics' => (new Metrics())->data(), 'projects' => []];
        }
        $query = ['SELECT' => ['glpi_tickets.id'], 'DISTINCT' => true, 'FROM' => Ticket::getTable(), 'WHERE' => [
            'glpi_tickets.entities_id' => $entity, 'glpi_tickets.is_deleted' => 0,
            'AND' => [['glpi_tickets.date' => ['>=', gmdate('Y-m-d H:i:s', $from)]],
                ['glpi_tickets.date' => ['<=', gmdate('Y-m-d H:i:s', $to)]]]],
            'ORDER' => ['glpi_tickets.id ASC'], 'LIMIT' => 201];
        $rows = $DB->request(array_merge_recursive($query, $visibility));
        if (count($rows) > 200) {
            throw new RuntimeException('Narrow the dashboard period to fit the interactive budget.');
        }
        $metrics = new Metrics();
        $visible = [];
        $projects = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            try {
                $ticket = TicketAccess::check($id);
            } catch (RuntimeException) {
                continue; // No aggregate is computed from an inaccessible native ticket.
            }
            if ((int) $ticket->fields['entities_id'] !== $entity || (int) $ticket->fields['is_deleted'] !== 0) {
                throw new RuntimeException('Dashboard source changed.');
            }
            $visible[] = $id;
            $guard = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['entities_id' => $entity,
                'connections_id' => $connectionId, 'tickets_id' => $id, 'state' => 'linked'], 'LIMIT' => 1])->current();
            if ($guard) {
                $projects[$guard['project_guid']] = true;
                if ($projectGuid !== '' && $guard['project_guid'] !== $projectGuid) {
                    $guard = null;
                }
            }
            $closed = in_array(
                (int) $ticket->fields['status'],
                array_merge(Ticket::getSolvedStatusArray(), Ticket::getClosedStatusArray()),
                true
            );
            $created = strtotime($ticket->fields['date'] . ' UTC');
            $resolved = $closed && !empty($ticket->fields['solvedate']) ? strtotime($ticket->fields['solvedate'] . ' UTC') : false;
            $metrics->ticket(
                $id,
                (bool) $guard,
                $closed,
                $guard && $created !== false && (int) $guard['created_at'] >= $created ? (int) $guard['created_at'] - $created : null,
                $resolved !== false && $created !== false && $resolved >= $created ? $resolved - $created : null
            );
            if ($guard) {
                $scope = new WorkScope($entity, $connectionId, $id, $actor, $guard['project_guid'], str_repeat('0', 64));
                try {
                    $cached = (new NativeObservationStore($scope, static function () use ($id): void {
                        TicketAccess::check($id);
                    }))->current((int) $guard['roots_id']);
                } catch (\Throwable) {
                    $cached = null; // Missing/unreadable retained evidence stays explicitly unknown.
                }
                $metrics->root(
                    (int) $guard['roots_id'],
                    $cached['observation'] ?? null,
                    $cached['process'] ?? null,
                    $cached['checked_at'] ?? null
                );
            }
            $operations = $DB->request(['SELECT' => ['id', 'project_guid'], 'FROM' => WorkSchema::OPERATIONS,
                'WHERE' => ['entities_id' => $entity, 'connections_id' => $connectionId, 'tickets_id' => $id], 'LIMIT' => 2]);
            if (count($operations) > 1) {
                throw new RuntimeException('Dashboard operation origin is ambiguous.');
            }
            foreach ($operations as $operation) {
                $projects[$operation['project_guid']] = true;
                if ($projectGuid !== '' && $operation['project_guid'] !== $projectGuid) {
                    continue;
                }
                $nodes = $DB->request(['SELECT' => ['state'], 'FROM' => WorkSchema::NODES,
                    'WHERE' => ['operations_id' => (int) $operation['id']], 'LIMIT' => 201]);
                if (count($nodes) > 200) {
                    throw new RuntimeException('Dashboard operation budget exceeded.');
                }
                $states = [];
                foreach ($nodes as $node) {
                    $states[] = $node['state'];
                }
                $metrics->operations($states);
            }
        }
        foreach ($visible as $id) {
            $ticket = TicketAccess::check($id);
            if ((int) $ticket->fields['entities_id'] !== $entity || (int) $ticket->fields['is_deleted'] !== 0) {
                throw new RuntimeException('Dashboard source changed during aggregation.');
            }
        }
        $knownProjects = array_keys($projects);
        sort($knownProjects, SORT_STRING);
        foreach ($knownProjects as $guid) {
            if (!preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/', $guid)) {
                throw new RuntimeException('Dashboard project origin requires review.');
            }
        }
        if ($projectGuid !== '' && !isset($projects[$projectGuid])) {
            throw new RuntimeException('Dashboard project is not available in the authorized cohort.');
        }
        return ['metrics' => $metrics->data(), 'projects' => $knownProjects];
    }

    private static function integer(mixed $value, int $minimum): int
    {
        $result = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => 2147483647]]);
        if ($result === false) {
            throw new RuntimeException('Invalid dashboard selection.');
        }
        return $result;
    }

    private static function date(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)) {
            throw new RuntimeException('Invalid dashboard date.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d') !== $value || (int) $date->format('Y') < 2000) {
            throw new RuntimeException('Invalid dashboard date.');
        }
        return $date->getTimestamp();
    }
}
