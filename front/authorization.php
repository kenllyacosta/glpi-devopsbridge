<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Devopsbridge\Persistence\NativeWorkAuthorization;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TicketTab;
use GlpiPlugin\Devopsbridge\TicketWorkPolicy;

if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
Session::checkRight(Rights::VIEW, READ);
Session::checkRight(Rights::CREATE, READ);
if (!Plugin::isPluginActive('devopsbridge')) {
    http_response_code(404);
    exit;
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
    http_response_code(413);
    exit;
}
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$ids = [];
foreach (['tickets_id', 'connections_id', 'operations_id'] as $name) {
    $ids[$name] = filter_var($input[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($ids[$name] === false) {
        http_response_code(400);
        exit;
    }
}
$ticketId = $ids['tickets_id'];
$connectionId = $ids['connections_id'];
$operationId = $ids['operations_id'];
try {
    TicketTab::ticket($ticketId);
    $policy = new TicketWorkPolicy($ticketId, $connectionId);
    $scope = $policy->scope();
    $connection = $policy->connection();
    $store = new NativeWorkAuthorization($scope, $policy->authorize(...), $connection->readerForTicket($policy));
} catch (RuntimeException) {
    http_response_code(403);
    exit;
}
$preview = null;
$message = '';
$redirect = false;
foreach ($_SESSION['devopsbridge_authorization_previews'] ?? [] as $token => $entry) {
    if (($entry['expires'] ?? 0) < time()) {
        unset($_SESSION['devopsbridge_authorization_previews'][$token]);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quota = $_SESSION['devopsbridge_authorization_quota'] ?? ['reset' => 0, 'count' => 0];
    if ($quota['reset'] <= time()) {
        $quota = ['reset' => time() + 60, 'count' => 0];
    }
    if ($quota['count'] >= 20) {
        http_response_code(429);
        header('Retry-After: ' . max(1, $quota['reset'] - time()));
        exit;
    }
    ++$quota['count'];
    $_SESSION['devopsbridge_authorization_quota'] = $quota;
    try {
        if (($input['action'] ?? '') === 'preview') {
            $preview = $store->preview($operationId);
            foreach ($preview['nodes'] as &$node) {
                $node['state_label'] = TicketTab::statusLabel($node['state']);
            }
            unset($node);
            $nonce = bin2hex(random_bytes(24));
            $_SESSION['devopsbridge_authorization_previews'] = [$nonce => [
                'expires' => time() + 600, 'scope' => $scope->criteria(), 'operation_id' => $operationId,
                'digest' => $preview['digest'], 'parent_revision' => $preview['parent_revision'],
            ]];
            $preview['nonce'] = $nonce;
        } elseif (($input['action'] ?? '') === 'confirm') {
            $nonce = $input['approval'] ?? '';
            $entry = is_string($nonce) ? ($_SESSION['devopsbridge_authorization_previews'][$nonce] ?? null) : null;
            if (
                !is_array($entry) || $entry['expires'] < time() || $entry['scope'] !== $scope->criteria()
                || $entry['operation_id'] !== $operationId || ($input['confirmed_authorization'] ?? '') !== '1'
            ) {
                throw new RuntimeException('An unchanged explicit authorization review is required.');
            }
            unset($_SESSION['devopsbridge_authorization_previews'][$nonce]);
            $store->renew($operationId, $entry['digest'], $entry['parent_revision']);
            $redirect = true;
        } else {
            throw new RuntimeException('Unknown authorization action.');
        }
    } catch (Throwable) {
        http_response_code(400);
        $message = __('Authorization could not be renewed. Review permissions, connection and pending work.', 'devopsbridge');
        $preview = null;
    }
}
global $CFG_GLPI;
$root = ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/';
$ticketUrl = $root . 'ticket.php?tickets_id=' . $ticketId . '&connections_id=' . $connectionId;
if ($redirect) {
    Html::redirect($ticketUrl);
}
Html::header(__('DevOps Bridge', 'devopsbridge'), $_SERVER['PHP_SELF'], 'config', 'plugins');
TemplateRenderer::getInstance()->display('@devopsbridge/authorization.html.twig', [
    'target' => $root . 'authorization.php', 'ticket_url' => $ticketUrl, 'ticket_id' => $ticketId,
    'connection_id' => $connectionId, 'operation_id' => $operationId, 'preview' => $preview, 'message' => $message,
]);
Html::footer();
