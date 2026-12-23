<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Configuration\ConnectionTestReadiness;
use GlpiPlugin\Devopsbridge\Configuration\ConnectionDiagnostics;

if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
Session::checkRight('config', UPDATE);
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CONFIGURE, READ);
if (!Plugin::isPluginActive('devopsbridge')) {
    http_response_code(404);
    exit;
}
\Glpi\Security\ReAuth\ReAuthManager::getInstance()->checkReAuthenticationOrRedirect();
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($id === false) {
    http_response_code(400);
    exit;
}
$record = new ConnectionRecord();
if ($id > 0 && (!$record->getFromDB($id) || !Session::haveAccessToEntity((int) $record->fields['entities_id']))) {
    http_response_code(403);
    exit;
}
global $CFG_GLPI;
$target = $CFG_GLPI['root_doc'] . '/plugins/devopsbridge/front/connections.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $saved = $id > 0 ? $record->update($_POST) : $record->add($_POST);
        if ($saved) {
            Session::addMessageAfterRedirect(__('Connection saved.', 'devopsbridge'));
            $savedId = $id > 0 ? $id : (int) $saved;
            if (
                $record->getFromDB($savedId)
                && GlpiPlugin\Devopsbridge\Rights::allowed(GlpiPlugin\Devopsbridge\Rights::CATALOG)
                && GlpiPlugin\Devopsbridge\Configuration\MetadataFreshness::needsRefresh($record->fields, $record->fingerprint(), time())
                && time() - (int) ($_SESSION['devopsbridge_connection_test'] ?? 0) >= 10
            ) {
                $_SESSION['devopsbridge_connection_test'] = time();
                try {
                    $record->discoverMetadata();
                    Session::addMessageAfterRedirect(__('Project metadata imported.', 'devopsbridge'));
                } catch (Throwable) {
                    Session::addMessageAfterRedirect(
                        __(
                            'Connection saved, but metadata refresh failed. Check permissions and the RefreshMetadata automatic action.',
                            'devopsbridge'
                        ),
                        false,
                        ERROR
                    );
                }
            }
            $id = $savedId;
        }
    } elseif (in_array($action, ['test', 'discover'], true) && $id > 0) {
        if ($action === 'discover') {
            Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CATALOG, READ);
        }
        $readiness = ConnectionTestReadiness::evaluate($_POST, $record->fields);
        if ($readiness !== ConnectionTestReadiness::READY) {
            $message = $readiness === ConnectionTestReadiness::UNSAVED
                ? __('Save your changes, including any new credential, before testing the connection.', 'devopsbridge')
                : __('This connection is inactive. Activate it and save before testing.', 'devopsbridge');
            Session::addMessageAfterRedirect($message, false, ERROR);
            Html::redirect($target . '?id=' . $id);
        }
        $last = (int) ($_SESSION['devopsbridge_connection_test'] ?? 0);
        if (time() - $last < 10) {
            Session::addMessageAfterRedirect(__('Wait before testing another connection.', 'devopsbridge'), false, ERROR);
        } else {
            $_SESSION['devopsbridge_connection_test'] = time();
            try {
                if ($action === 'discover') {
                    $record->discoverMetadata();
                    Session::addMessageAfterRedirect(__('Project metadata imported.', 'devopsbridge'));
                } else {
                    $record->testConnection();
                    Session::addMessageAfterRedirect(__('Connection successful.', 'devopsbridge'));
                }
            } catch (Throwable $error) {
                Session::addMessageAfterRedirect(
                    $action === 'discover'
                        ? __('Metadata import failed. Check work item read permissions and HTTP limits.', 'devopsbridge')
                        : __(ConnectionDiagnostics::messageKey($error, $record->fields['auth_type']), 'devopsbridge'),
                    false,
                    ERROR
                );
            }
        }
    } else {
        http_response_code(400);
        exit;
    }
    Html::redirect($target . ($id > 0 ? '?id=' . $id : ''));
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}
$entities = [];
$entityModel = new Entity();
foreach (Session::getActiveEntities() as $entityId) {
    if ($entityModel->getFromDB((int) $entityId)) {
        $entities[(int) $entityId] = $entityModel->fields['completename'];
    }
}
$rows = $record->find(['entities_id' => array_keys($entities)], ['name'], 100);
$safeRows = [];
foreach ($rows as $row) {
    $safeRows[] = array_intersect_key($row, array_flip(['id', 'name', 'organization', 'project', 'entities_id', 'is_active']));
}
$values = $id > 0 ? array_diff_key($record->fields, ['credential' => true]) : [
    'id' => 0, 'entities_id' => Session::getActiveEntity(), 'name' => '', 'organization' => '', 'project' => '',
    'team' => '', 'area_path' => '', 'iteration_path' => '', 'auth_type' => 'entra', 'tenant_id' => '', 'client_id' => '', 'is_active' => 0,
    'parent_type' => 'User Story', 'child_type' => 'Task', 'allow_ticket_transfer' => 0, 'sync_enabled' => 0,
];
$catalog = $id > 0 ? $record->cachedMetadata() : null;
Html::header(__('DevOps Bridge', 'devopsbridge'), '', 'config');
TemplateRenderer::getInstance()->display('@devopsbridge/connections.html.twig', [
    'connections' => $safeRows, 'connection' => $values, 'entities' => $entities, 'target' => $target,
    'catalog' => $catalog, 'can_discover' => GlpiPlugin\Devopsbridge\Rights::allowed(GlpiPlugin\Devopsbridge\Rights::CATALOG),
]);
Html::footer();
