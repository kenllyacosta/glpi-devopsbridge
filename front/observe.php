<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use GlpiPlugin\Devopsbridge\Persistence\NativeObservationStore;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\Sync\HierarchyObserver;
use GlpiPlugin\Devopsbridge\TicketAccess;
use GlpiPlugin\Devopsbridge\TicketObservations;
use GlpiPlugin\Devopsbridge\TicketSyncPolicy;

if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
Session::checkRight(Rights::VIEW, READ);
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
    http_response_code(413);
    exit;
}
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$ticketId = filter_var($input['tickets_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$connectionId = filter_var($input['connections_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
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
$message = '';
$redirect = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quota = $_SESSION['devopsbridge_observation_quota'] ?? ['reset' => 0, 'count' => 0];
    if ($quota['reset'] <= time()) {
        $quota = ['reset' => time() + 60, 'count' => 0];
    }
    if ($quota['count'] >= 20) {
        http_response_code(429);
        header('Retry-After: ' . max(1, $quota['reset'] - time()));
        exit;
    }
    ++$quota['count'];
    $_SESSION['devopsbridge_observation_quota'] = $quota;
    try {
        if (($input['action'] ?? '') !== 'refresh') {
            throw new RuntimeException('Unknown observation action.');
        }
        $policy = new TicketSyncPolicy($ticketId, $connectionId);
        $target = $policy->target();
        $scope = $policy->scope();
        $connection = $policy->connection();
        $observer = new HierarchyObserver($connection->observationReaderForTicket($policy), $policy->authorize(...));
        $observation = $observer->observe(
            $target['identity']->remoteId,
            $connection->fields['parent_type'],
            $connection->fields['child_type']
        );
        (new NativeObservationStore($scope, $policy->authorize(...)))->save($observation, $target['root_id'], $target['version']);
        $redirect = true;
    } catch (\Throwable) {
        http_response_code(400);
        $message = __('Observation could not finish. Review permissions, connection, process and hierarchy.', 'devopsbridge');
    }
}
global $CFG_GLPI;
if ($redirect) {
    Html::redirect(($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/observe.php?tickets_id=' . $ticketId
        . '&connections_id=' . $connectionId);
}
try {
    TicketAccess::check($ticketId);
} catch (RuntimeException) {
    http_response_code(403);
    exit;
}
Html::header(__('DevOps Bridge', 'devopsbridge'), $_SERVER['PHP_SELF'], 'config', 'plugins');
TicketObservations::render($ticketId, $connectionId, $message);
Html::footer();
