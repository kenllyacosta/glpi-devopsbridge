<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// GLPI's kernel loads legacy plugin front scripts; never bootstrap deprecated includes.php.
if (!defined('GLPI_ROOT')) {
    http_response_code(404);
    exit;
}

Session::checkRight('config', UPDATE);
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CONFIGURE, READ);
if (!Plugin::isPluginActive('devopsbridge')) {
    http_response_code(404);
    exit;
}
Html::redirect(Config::getFormURL() . '?forcetab=' . rawurlencode(GlpiPlugin\Devopsbridge\ConfigTab::class . '$1'));
