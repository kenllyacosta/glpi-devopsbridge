<?php

// SPDX-License-Identifier: GPL-3.0-or-later
if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}
Session::checkCentralAccess();
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::VIEW, READ);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}
header('Cache-Control: private, no-store');
$quota = $_SESSION['devopsbridge_dashboard_quota'] ?? ['reset' => 0, 'count' => 0];
if ($quota['reset'] <= time()) {
    $quota = ['reset' => time() + 60, 'count' => 0];
}
if ($quota['count'] >= 20) {
    http_response_code(429);
    header('Retry-After: ' . max(1, $quota['reset'] - time()));
    exit;
}
++$quota['count'];
$_SESSION['devopsbridge_dashboard_quota'] = $quota;
Html::header(__('DevOps Bridge', 'devopsbridge'), $_SERVER['PHP_SELF'], 'config', 'plugins');
try {
    GlpiPlugin\Devopsbridge\DashboardView::render($_GET);
} catch (Throwable) {
    http_response_code(400);
    $message = __('Dashboard unavailable. Review permissions and filters, or select a shorter period.', 'devopsbridge');
    echo '<div class="container-xl"><div class="alert alert-warning" role="alert">'
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
        . '</div></div>';
}
Html::footer();
