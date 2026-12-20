<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Persistence\NativeTemplateCatalog;
use GlpiPlugin\Devopsbridge\Persistence\TemplateSchema;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TaskTemplateRecord;
use GlpiPlugin\Devopsbridge\WorkItemForm;
use GlpiPlugin\Devopsbridge\Configuration\FormCompleteness;
use GlpiPlugin\Devopsbridge\Configuration\IncompleteFormException;

if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
Session::checkRight(Rights::CATALOG, READ);
if (!Plugin::isPluginActive('devopsbridge')) {
    http_response_code(404);
    exit;
}
global $DB, $CFG_GLPI;
if (!$DB->tableExists(TemplateSchema::TABLE, false)) {
    http_response_code(503);
    exit;
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576) {
    http_response_code(413);
    exit;
}
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$connectionId = filter_var($input['connections_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($id === false || $connectionId === false) {
    http_response_code(400);
    exit;
}
$target = ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/templates.php';
$form = ['id' => $id, 'connections_id' => $connectionId, 'name' => '', 'itilcategories_id' => 0,
    'request_type' => 0, 'is_active' => 0, 'version' => 0];
$draft = [[]];
try {
    if ($id > 0) {
        $details = NativeTemplateCatalog::details($id);
        $form = array_intersect_key($details, $form);
        $draft = $details['tasks'];
        $connectionId = (int) $form['connections_id'];
    }
    $connection = $connectionId > 0 ? NativeTemplateCatalog::connection($connectionId) : null;
} catch (RuntimeException) {
    http_response_code(403);
    exit;
}
$message = '';
$redirect = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quota = $_SESSION['devopsbridge_template_quota'] ?? ['reset' => 0, 'count' => 0];
    if ($quota['reset'] <= time()) {
        $quota = ['reset' => time() + 60, 'count' => 0];
    }
    if ($quota['count'] >= 20) {
        http_response_code(429);
        header('Retry-After: ' . max(1, $quota['reset'] - time()));
        exit;
    }
    ++$quota['count'];
    $_SESSION['devopsbridge_template_quota'] = $quota;
    try {
        FormCompleteness::assertComplete($input);
        $action = $input['action'] ?? '';
        if ($action === 'examples') {
            NativeTemplateCatalog::examples($connectionId);
            Session::addMessageAfterRedirect(__('Example templates created or preserved.', 'devopsbridge'));
            $redirect = $target . '?connections_id=' . $connectionId;
        } elseif ($action === 'deactivate') {
            $version = filter_var($input['version'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($version === false) {
                throw new InvalidArgumentException('Invalid template version.');
            }
            NativeTemplateCatalog::deactivate($id, $version);
            Session::addMessageAfterRedirect(__('Task template deactivated.', 'devopsbridge'));
            $redirect = $target . '?id=' . $id;
        } elseif (in_array($action, ['add_task', 'save'], true) || isset($input['remove_task'])) {
            $draft = WorkItemForm::rows($input['draft'] ?? null, 50);
            foreach (['name', 'itilcategories_id', 'request_type', 'is_active'] as $key) {
                if (!is_string($input[$key] ?? null)) {
                    throw new InvalidArgumentException('Invalid template field.');
                }
                $form[$key] = $input[$key];
            }
            if ($action === 'add_task' && count($draft) < 50) {
                $draft[] = [];
            } elseif (isset($input['remove_task'])) {
                $remove = filter_var($input['remove_task'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                if ($remove !== false && isset($draft[$remove]) && count($draft) > 1) {
                    array_splice($draft, $remove, 1);
                }
            } elseif ($action === 'save') {
                $saved = NativeTemplateCatalog::save($id, $input + ['draft' => $draft]);
                Session::addMessageAfterRedirect(__('Task template saved.', 'devopsbridge'));
                $redirect = $target . '?id=' . $saved;
            }
        } else {
            throw new InvalidArgumentException('Unknown template action.');
        }
    } catch (IncompleteFormException) {
        http_response_code(400);
        $message = __('Submission incomplete. Return to the form, reduce the number of Tasks and try again.', 'devopsbridge');
    } catch (Throwable) {
        http_response_code(400);
        $message = __('Template changes were not saved. Check current metadata, scope, required fields and version.', 'devopsbridge');
    }
}
// GLPI 12 throws its native RedirectException; it must reach the kernel unchanged.
if ($redirect !== '') {
    Html::redirect($redirect);
}
$connections = [0 => __('Select a connection', 'devopsbridge')];
foreach (
    $DB->request(['SELECT' => ['id', 'name'], 'FROM' => ConnectionRecord::getTable(),
    'WHERE' => ['entities_id' => Session::getActiveEntities()], 'ORDER' => ['name ASC']]) as $row
) {
    $connections[(int) $row['id']] = $row['name'];
}
$templates = iterator_to_array($DB->request(['SELECT' => ['id', 'name', 'connections_id', 'is_active', 'version'],
    'FROM' => TemplateSchema::TABLE, 'WHERE' => ['entities_id' => Session::getActiveEntities()], 'ORDER' => ['name ASC'], 'LIMIT' => 200]));
$catalog = $connection?->cachedMetadata();
if (
    $id > 0 && $catalog !== null && ($details['project_guid'] !== strtolower($catalog['project']['id'])
    || $details['child_type'] !== $connection->fields['child_type'])
) {
    $catalog = null;
    $message = __('The template is bound to a previous project or child type. Create a new template after review.', 'devopsbridge');
}
$forms = [];
if ($catalog !== null && ($catalog['child_supported'] ?? false)) {
    foreach ($draft as $values) {
        $defaults = ['System.AreaPath' => $connection->fields['area_path'],
            'System.IterationPath' => $connection->fields['iteration_path']];
        $forms[] = ['controls' => WorkItemForm::controls($catalog, $connection->fields['child_type'], $values + $defaults)];
    }
}
$categories = [0 => __('All categories', 'devopsbridge')];
if ($connection !== null) {
    $entity = (int) $connection->fields['entities_id'];
    $ancestors = array_values(getAncestorsOf('glpi_entities', $entity));
    $criteria = ['entities_id' => $entity];
    if ($ancestors !== []) {
        $criteria = ['OR' => [['entities_id' => $entity], ['entities_id' => $ancestors, 'is_recursive' => 1]]];
    }
    foreach ((new ITILCategory())->find($criteria, ['completename ASC']) as $row) {
        if (
            (int) $row['entities_id'] === $entity || ((int) $row['is_recursive']
            && in_array((int) $row['entities_id'], getAncestorsOf('glpi_entities', $entity)))
        ) {
            $category = new ITILCategory();
            if ($category->can((int) $row['id'], READ)) {
                $categories[(int) $row['id']] = $row['completename'];
            }
        }
    }
}
$history = '';
if ($id > 0 && Rights::allowed(Rights::HISTORY) && Log::canView()) {
    $record = new TaskTemplateRecord();
    if ($record->can($id, READ)) {
        ob_start();
        Log::showForItem($record);
        $history = ob_get_clean();
    }
}
Html::header(__('Task templates', 'devopsbridge'), $_SERVER['PHP_SELF'], 'config', 'plugins');
TemplateRenderer::getInstance()->display('@devopsbridge/templates.html.twig', [
    'target' => $target, 'form' => $form, 'connection_id' => $connectionId, 'connections' => $connections,
    'templates' => $templates, 'categories' => $categories, 'forms' => $forms, 'can_edit' => $forms !== [],
    'message' => $message, 'history' => $history,
]);
Html::footer();
