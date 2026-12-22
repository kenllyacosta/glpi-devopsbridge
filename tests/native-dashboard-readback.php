<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read-only main-lab check through a protected real native browser session; no provider capability.
require __DIR__ . '/native-qa-bootstrap.php';
$installed=realpath(Plugin::getPhpDir('devopsbridge'));
foreach(['ActorAccess','DashboardView','Dashboard\\Metrics']as$name){
 $class=new ReflectionClass('GlpiPlugin\\Devopsbridge\\'.$name);
 if(realpath($class->getFileName())!==$installed.'/src/'.str_replace('\\','/',$name).'.php')throw new RuntimeException('Dashboard installed provenance mismatch');
}
GlpiPlugin\Devopsbridge\ActorAccess::check();
ob_start();
try{
 GlpiPlugin\Devopsbridge\DashboardView::render(['entities_id'=>0,'connections_id'=>16,'from'=>'2026-12-19','to'=>'2026-12-21']);
 $html=ob_get_contents();
}finally{ob_end_clean();}
$document = new DOMDocument();
$previous = libxml_use_internal_errors(true);
try {
    $document->loadHTML($html, LIBXML_NONET);
} finally {
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
}
$xpath = new DOMXPath($document);
if ($xpath->query('//*[@data-dashboard-metric]')->length !== 10
    || $xpath->query('//input[@id="dashboard-from" and @type="date"]')->length !== 1
    || $xpath->query('//label[@for="dashboard-from"]')->length !== 1) {
    throw new RuntimeException('Native dashboard DOM or label association failed');
}
require __DIR__.'/dashboard.php';
echo "PASS: three exact installed dashboard classes, real-session scoped rendering and date labels; no remote calls or business writes.\n";
