<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use GLPIKey;
use Glpi\Exception\Database\StatementException;
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TaskTemplateRecord;
use GlpiPlugin\Devopsbridge\Templates\TaskTemplate;
use GlpiPlugin\Devopsbridge\Templates\TemplateExamples;
use GlpiPlugin\Devopsbridge\TicketWorkPolicy;
use GlpiPlugin\Devopsbridge\Work\WorkItemDraft;
use InvalidArgumentException;
use ITILCategory;
use Log;
use RuntimeException;
use Session;
use Throwable;
use Ticket;

/** Explicit use cases; no generic write endpoint can bypass scope/version/audit checks. */
final class NativeTemplateCatalog
{
    /** @return array<string, mixed> */
    public static function details(int $id): array
    {
        $row = self::managed($id);
        return array_diff_key($row, ['payload' => true]) + ['tasks' => self::decode($row)->tasks];
    }

    /** @param array<string, mixed> $input */
    public static function save(int $id, #[\SensitiveParameter] array $input): int
    {
        return self::saveDefinition($id, $input);
    }

    /** @param array<string, mixed> $input */
    private static function saveDefinition(int $id, #[\SensitiveParameter] array $input, ?string $exampleKey = null): int
    {
        self::authorizeManagement();
        $existing = $id > 0 ? self::managed($id) : null;
        $connectionId = self::integer($input['connections_id'] ?? null, 1);
        $connection = self::connection($connectionId);
        $catalog = $connection->cachedMetadata();
        if ($catalog === null || !($catalog['child_supported'] ?? false)) {
            throw new RuntimeException('Import current child-type metadata before saving templates.');
        }
        if (
            $existing !== null && ((int) $existing['connections_id'] !== $connectionId
            || (int) $existing['entities_id'] !== (int) $connection->fields['entities_id']
            || $existing['project_guid'] !== strtolower($catalog['project']['id'])
            || $existing['child_type'] !== $connection->fields['child_type'])
        ) {
            throw new RuntimeException('Template ownership cannot be moved.');
        }
        $version = $existing === null ? 0 : self::integer($input['version'] ?? null, 1);
        if ($existing !== null && $version !== (int) $existing['version']) {
            throw new RuntimeException('The template changed; reload before editing.');
        }
        $name = $input['name'] ?? null;
        if (!is_string($name) || trim($name) === '' || mb_strlen($name) > 255 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
            throw new InvalidArgumentException('Invalid template name.');
        }
        $entity = (int) $connection->fields['entities_id'];
        $categoryId = self::integer($input['itilcategories_id'] ?? 0, 0);
        if ($categoryId > 0) {
            $category = new ITILCategory();
            if (!$category->can($categoryId, READ)) {
                throw new RuntimeException('Category is not accessible.');
            }
            $categoryEntity = (int) $category->fields['entities_id'];
            if (
                $categoryEntity !== $entity && (!(int) $category->fields['is_recursive']
                || !in_array($categoryEntity, getAncestorsOf('glpi_entities', $entity)))
            ) {
                throw new RuntimeException('Category belongs to another entity scope.');
            }
        }
        $template = new TaskTemplate(
            $entity,
            $connectionId,
            strtolower($catalog['project']['id']),
            $connection->fields['child_type'],
            $categoryId,
            self::integer($input['request_type'] ?? 0, 0),
            self::integer($input['is_active'] ?? 0, 0) === 1,
            $input['draft'] ?? []
        );
        if (!in_array(self::integer($input['is_active'] ?? 0, 0), [0, 1], true)) {
            throw new InvalidArgumentException('Invalid template activation state.');
        }
        self::validateProcess($template, $catalog);
        $key = self::key();
        $plain = json_encode($template->tasks, JSON_THROW_ON_ERROR);
        $cipher = $key->encrypt($plain);
        if ($cipher === '' || hash_equals($cipher, $plain)) {
            throw new RuntimeException('Template encryption failed.');
        }
        $values = ['entities_id' => $entity, 'connections_id' => $connectionId, 'name' => trim($name),
            'project_guid' => $template->projectGuid, 'child_type' => $template->childType,
            'itilcategories_id' => $categoryId, 'request_type' => $template->requestType, 'is_active' => $template->active ? 1 : 0,
            'payload' => $cipher, 'version' => $version + 1, 'users_id' => (int) Session::getLoginUserID(), 'updated_at' => time()];
        global $DB;
        $DB->beginTransaction();
        try {
            if ($existing === null) {
                $DB->insert(TemplateSchema::TABLE, $values + ['example_key' => $exampleKey]);
                $id = (int) $DB->insertId();
            } else {
                $DB->update(TemplateSchema::TABLE, $values, ['id' => $id, 'entities_id' => $entity,
                    'connections_id' => $connectionId, 'version' => $version]);
                if ($DB->getAffectedRows() !== 1) {
                    throw new RuntimeException('Concurrent template edit rejected.');
                }
            }
            self::audit($id, $version === 0 ? 'created' : 'updated', $version + 1);
            $DB->commit();
            return $id;
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    public static function deactivate(int $id, int $version): void
    {
        $row = self::managed($id);
        global $DB;
        $DB->beginTransaction();
        try {
            $DB->update(
                TemplateSchema::TABLE,
                ['is_active' => 0, 'version' => $version + 1,
                'users_id' => (int) Session::getLoginUserID(), 'updated_at' => time()],
                ['id' => $id, 'entities_id' => $row['entities_id'], 'version' => $version]
            );
            if ($DB->getAffectedRows() !== 1) {
                throw new RuntimeException('Concurrent template edit rejected.');
            }
            self::audit($id, 'deactivated', $version + 1);
            $DB->commit();
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    /** @return list<int> Existing examples are never overwritten/reactivated on retry. */
    public static function examples(int $connectionId): array
    {
        $connection = self::connection($connectionId);
        $ids = [];
        global $DB;
        foreach (TemplateExamples::all() as $key => $example) {
            $where = ['connections_id' => $connectionId, 'example_key' => $key,
                'entities_id' => (int) $connection->fields['entities_id']];
            $existing = $DB->request(['FROM' => TemplateSchema::TABLE, 'WHERE' => $where])->current();
            if ($existing) {
                $ids[] = (int) $existing['id'];
                continue;
            }
            try {
                $ids[] = self::saveDefinition(0, ['connections_id' => $connectionId, 'name' => $example['name'],
                    'draft' => $example['tasks'], 'is_active' => 1], $key);
            } catch (StatementException $error) {
                $existing = $DB->request(['FROM' => TemplateSchema::TABLE, 'WHERE' => $where])->current();
                if ((int) $error->getCode() !== 1062 || !$existing) {
                    throw $error;
                }
                $ids[] = (int) $existing['id'];
            }
        }
        return $ids;
    }

    /** @return array<int, string> */
    public static function choices(TicketWorkPolicy $policy): array
    {
        $scope = $policy->scope();
        $connection = $policy->connection();
        $ticket = new Ticket();
        $ticket->getFromDB($scope->ticketId);
        global $DB;
        $choices = [];
        foreach (
            $DB->request(['SELECT' => ['id', 'name'], 'FROM' => TemplateSchema::TABLE, 'WHERE' => [
            'entities_id' => $scope->entityId, 'connections_id' => $scope->connectionId,
            'project_guid' => $scope->projectGuid, 'child_type' => $connection->fields['child_type'], 'is_active' => 1,
            'itilcategories_id' => [0, (int) $ticket->fields['itilcategories_id']], 'request_type' => [0, (int) $ticket->fields['type']],
            ], 'ORDER' => ['name ASC'], 'LIMIT' => 201]) as $row
        ) {
            $choices[(int) $row['id']] = $row['name'];
        }
        if (count($choices) > 200) {
            throw new RuntimeException('Refine matching templates before selecting.');
        }
        return $choices;
    }

    /** @param list<array<string, string>> $draft
     * @return list<array<string, string>>
     */
    public static function append(int $id, TicketWorkPolicy $policy, #[\SensitiveParameter] array $draft, bool $tasksOnly = false): array
    {
        $scope = $policy->scope();
        $connection = $policy->connection();
        global $DB;
        $row = $DB->request(['FROM' => TemplateSchema::TABLE, 'WHERE' => ['id' => $id,
            'entities_id' => $scope->entityId, 'connections_id' => $scope->connectionId, 'is_active' => 1]])->current();
        if (!$row) {
            throw new RuntimeException('Template is not accessible.');
        }
        $template = self::decode($row);
        $ticket = new Ticket();
        $ticket->getFromDB($scope->ticketId);
        if (
            !$template->matches(
                $scope->entityId,
                $scope->connectionId,
                $scope->projectGuid,
                $connection->fields['child_type'],
                (int) $ticket->fields['itilcategories_id'],
                (int) $ticket->fields['type']
            )
        ) {
            throw new RuntimeException('Template does not match this ticket/project/type.');
        }
        $catalog = $connection->cachedMetadata();
        if ($catalog === null) {
            throw new RuntimeException('Provider metadata expired.');
        }
        self::validateProcess($template, $catalog);
        $result = $tasksOnly ? $template->appendTasksTo($draft) : $template->appendTo($draft);
        if (
            Log::$use_queue || !Log::history($scope->ticketId, Ticket::class, [0, '', 'DevOps Bridge: selected Task template #'
            . $id . ' version ' . (int) $row['version'] . ' for an editable draft.'], '', Log::HISTORY_LOG_SIMPLE_MESSAGE)
        ) {
            throw new RuntimeException('Template selection audit could not be recorded.');
        }
        return $result;
    }

    public static function connection(int $id): ConnectionRecord
    {
        self::authorizeManagement();
        $connection = new ConnectionRecord();
        if ($id < 1 || !$connection->getFromDB($id) || !Session::haveAccessToEntity((int) $connection->fields['entities_id'])) {
            throw new RuntimeException('Connection is not accessible.');
        }
        return $connection;
    }

    private static function authorizeManagement(): void
    {
        Session::checkValidSessionId();
        if (!Rights::allowed(Rights::CATALOG)) {
            throw new RuntimeException('Template management is not authorized.');
        }
    }

    /** @return array<string, mixed> */
    private static function managed(int $id): array
    {
        self::authorizeManagement();
        global $DB;
        $row = $DB->request(['FROM' => TemplateSchema::TABLE,
            'WHERE' => ['id' => $id, 'entities_id' => Session::getActiveEntities()]])->current();
        if (!$row || $id < 1) {
            throw new RuntimeException('Template is not accessible.');
        }
        return $row;
    }

    /** @param array<string, mixed> $row */
    private static function decode(array $row): TaskTemplate
    {
        $plain = self::key()->decrypt($row['payload']);
        if (!is_string($plain) || hash_equals($plain, $row['payload'])) {
            throw new RuntimeException('Template decryption failed.');
        }
        return new TaskTemplate(
            (int) $row['entities_id'],
            (int) $row['connections_id'],
            $row['project_guid'],
            $row['child_type'],
            (int) $row['itilcategories_id'],
            (int) $row['request_type'],
            (int) $row['is_active'] === 1,
            json_decode($plain, true, 32, JSON_THROW_ON_ERROR)
        );
    }

    /** @param array<string, mixed> $catalog */
    private static function validateProcess(TaskTemplate $template, array $catalog): void
    {
        $catalog['parent_type'] = $template->childType;
        WorkItemDraft::approve($catalog, $template->tasks);
    }

    private static function key(): GLPIKey
    {
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('GLPI encryption key is unavailable.');
        }
        return $key;
    }

    private static function integer(mixed $value, int $minimum): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum]]);
        if ($number === false || is_bool($value)) {
            throw new InvalidArgumentException('Invalid template identifier or selector.');
        }
        return $number;
    }

    private static function audit(int $id, string $action, int $version): void
    {
        if (
            Log::$use_queue || !Log::history(
                $id,
                TaskTemplateRecord::class,
                [0, '', 'DevOps Bridge: template ' . $action . ', version ' . $version],
                '',
                Log::HISTORY_LOG_SIMPLE_MESSAGE
            )
        ) {
            throw new RuntimeException('Template audit could not be recorded.');
        }
    }
}
