<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use GlpiPlugin\Devopsbridge\NativeTicketFlow;
use GlpiPlugin\Devopsbridge\Persistence\NativeDraftStore;
use GlpiPlugin\Devopsbridge\Persistence\NativeWorkStore;
use GlpiPlugin\Devopsbridge\TicketWorkPolicy;
use GlpiPlugin\Devopsbridge\Work\WorkItemProcessor;

if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576) {
    http_response_code(413);
    exit;
}
$operationId = 0;
try {
    GlpiPlugin\Devopsbridge\NativeExecutionState::check();
    $ticketId = filter_var($_POST['tickets_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $connectionId = filter_var($_POST['connections_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $kind = $_POST['batch_mode'] ?? 'create';
    if ($ticketId === false || $connectionId === false || !in_array($kind, ['create', 'append'], true)) {
        throw new InvalidArgumentException('Invalid scope.');
    }
    $policy = new TicketWorkPolicy($ticketId, $connectionId);
    $policy->authorize();
    $quota = $_SESSION['devopsbridge_flow_quota'] ?? ['reset' => 0, 'count' => 0];
    if ($quota['reset'] <= time()) {
        $quota = ['reset' => time() + 60, 'count' => 0];
    }
    if ($quota['count'] >= 90) {
        http_response_code(429);
        header('Retry-After: 60');
        exit;
    }
    ++$quota['count'];
    $_SESSION['devopsbridge_flow_quota'] = $quota;
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['save_draft', 'discard_draft'], true)) {
        $revision = NativeDraftStore::validateRevision($_POST['revision'] ?? null);
        $drafts = new NativeDraftStore($policy, $kind === 'append');
        if ($action === 'save_draft') {
            $json = $_POST['rows'] ?? null;
            if (!is_string($json) || strlen($json) > 524288) {
                throw new InvalidArgumentException('Invalid draft budget.');
            }
            $rows = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($rows)) {
                throw new InvalidArgumentException('Invalid draft.');
            }
            $result = ['revision' => $drafts->save($rows, $revision)];
        } else {
            $drafts->discard($revision);
            $result = ['revision' => 0];
        }
    } elseif (in_array($action, ['start', 'step', 'status', 'pause'], true)) {
        $operationId = filter_var($_POST['operations_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($operationId === false) {
            throw new InvalidArgumentException('Invalid operation.');
        }
        $result = NativeTicketFlow::status($policy, $operationId);
        if ($action === 'start') {
            NativeTicketFlow::enroll($policy, $operationId);
        } elseif ($action === 'pause') {
            NativeTicketFlow::stop($operationId);
        } elseif ($action === 'step') {
            if (!NativeTicketFlow::isRunning($policy, $operationId)) {
                throw new RuntimeException('Batch processing is not enrolled.');
            }
            if ($result['progress']['uncertain'] || $result['progress']['blocked'] || $result['progress']['finished']) {
                NativeTicketFlow::stop($operationId);
                echo json_encode(['ok' => true, 'step' => 'paused'] + $result, JSON_THROW_ON_ERROR);
                exit;
            }
            $processor = new WorkItemProcessor(
                new NativeWorkStore($policy->scope(), $policy->authorize(...)),
                $policy->connection()->gatewayForTicket($policy),
                $policy->authorize(...)
            );
            $step = $processor->advance($operationId);
            $result = NativeTicketFlow::status($policy, $operationId) + ['step' => $step->status];
            if ($step->status !== 'completed' || $result['progress']['finished']) {
                NativeTicketFlow::stop($operationId);
            }
        }
    } else {
        throw new InvalidArgumentException('Unknown action.');
    }
    echo json_encode(['ok' => true] + $result, JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    if ($operationId > 0) {
        NativeTicketFlow::stop($operationId);
    }
    $conflict = $error instanceof RuntimeException && $error->getCode() === 409;
    if ($error instanceof RuntimeException && $error->getCode() === 507) {
        http_response_code(507);
        echo json_encode(['ok' => false, 'message' => __(
            'Draft storage is full. Discard an older draft or contact an administrator.',
            'devopsbridge'
        )]);
        exit;
    }
    if ($error instanceof RuntimeException && $error->getCode() === 413) {
        http_response_code(413);
        echo json_encode(['ok' => false, 'message' => __('The draft is too large. Reduce the text or number of Tasks.', 'devopsbridge')]);
        exit;
    }
    http_response_code($conflict ? 409 : 403);
    echo json_encode(['ok' => false, 'message' => $conflict
        ? __('The draft changed in another tab. Reload before editing; your changes have not overwritten it.', 'devopsbridge')
        : __('The action stopped. Check your session, permissions and connection. No automatic retry was sent.', 'devopsbridge')]);
}
