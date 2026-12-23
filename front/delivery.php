<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TicketAccess;
use GlpiPlugin\Devopsbridge\TicketDeliveries;
use GlpiPlugin\Devopsbridge\TicketSyncPolicy;

if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
Session::checkRight(Rights::VIEW, READ);
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
    http_response_code(413);
    exit;
}
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$ticketId = filter_var($input['tickets_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
$connectionId = filter_var($input['connections_id'] ?? 0, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 0, 'max_range' => 2147483647],
]);
if ($ticketId === false || $connectionId === false) {
    http_response_code(400);
    exit;
}
try {
    TicketAccess::check($ticketId);
} catch (RuntimeException) {
    http_response_code(403);
    exit;
}
$report = null;
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        TicketAccess::check($ticketId, Rights::SYNC, true);
    } catch (RuntimeException) {
        http_response_code(403);
        exit;
    }
    $quota = $_SESSION['devopsbridge_delivery_quota'] ?? ['reset' => 0, 'count' => 0];
    if ($quota['reset'] <= time()) {
        $quota = ['reset' => time() + 60, 'count' => 0];
    }
    if ($quota['count'] >= 10) {
        http_response_code(429);
        header('Retry-After: ' . max(1, $quota['reset'] - time()));
        exit;
    }
    ++$quota['count'];
    $_SESSION['devopsbridge_delivery_quota'] = $quota;
    try {
        $action = $input['action'] ?? '';
        if (!in_array($action, ['refresh', 'pipeline'], true)) {
            throw new RuntimeException('Unknown delivery action.');
        }
        $policy = new TicketSyncPolicy($ticketId, $connectionId);
        $target = $policy->target();
        $connection = $policy->connection();
        if ($action === 'pipeline') {
            $pipelineId = filter_var($input['pipeline_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 2147483647],
            ]);
            $runId = filter_var($input['run_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 2147483647],
            ]);
            if ($pipelineId === false || $runId === false) {
                throw new RuntimeException('Invalid pipeline identifiers.');
            }
            $report = $connection->pipelineReaderForTicket($policy)->observe(
                $target['identity']->remoteId,
                $connection->fields['parent_type'],
                $pipelineId,
                $runId
            );
        } else {
            $report = $connection->deliveryReaderForTicket($policy)->observe(
                $target['identity']->remoteId,
                $connection->fields['parent_type']
            );
        }
        $current = $policy->target();
        if ($current['root_id'] !== $target['root_id'] || $current['version'] !== $target['version']) {
            throw new RuntimeException('Delivery association changed.');
        }
        $report['context'] = ['scope' => $policy->scope()->criteria(), 'root_id' => $target['root_id'], 'version' => $target['version']];
    } catch (\Throwable) {
        $report = null;
        http_response_code(400);
        $message = __('Delivery observation could not finish. Review permissions, connection and native links.', 'devopsbridge');
    }
}
try {
    TicketAccess::check($ticketId);
} catch (RuntimeException) {
    http_response_code(403);
    exit;
}
header('Cache-Control: private, no-store');
Html::header(__('DevOps Bridge', 'devopsbridge'), $_SERVER['PHP_SELF'], 'config', 'plugins');
TicketDeliveries::render($ticketId, $connectionId, $report, $message);
Html::footer();
