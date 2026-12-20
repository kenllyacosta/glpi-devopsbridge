<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Shared CLI bootstrap for a real, tracked web session in the authorized disposable lab.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES'
    || getenv('GLPI_ROOT') !== '/var/www/devopsbridge-lab/glpi') {
    exit(2);
}
$root = getenv('GLPI_ROOT');
require $root . '/vendor/autoload.php';
$sessionFile = '/var/tmp/devopsbridge-qa-session.json';
if (!is_file($sessionFile) || filesize($sessionFile) > 4096) {
    throw new RuntimeException('A protected, authenticated QA browser session is required');
}
$session = json_decode(file_get_contents($sessionFile), true, 8, JSON_THROW_ON_ERROR);
if (!is_string($session['name'] ?? null) || !preg_match('/\Aglpi_[a-f0-9]{128}\z/D', $session['name'])
    || !is_string($session['value'] ?? null) || !preg_match('/\A[A-Za-z0-9,-]{16,256}\z/D', $session['value'])) {
    throw new RuntimeException('Invalid browser session transport');
}
session_name($session['name']);
session_id($session['value']);
unset($session);
global $kernel;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
global $DB;
if ($DB->dbdefault !== 'devopsbridge_lab' || GLPI_VERSION !== '12.0.3') {
    throw new RuntimeException('Unexpected disposable installation');
}
Session::setPath();
Session::start();
Session::checkValidSessionId();
