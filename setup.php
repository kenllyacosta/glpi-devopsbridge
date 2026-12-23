<?php

// SPDX-License-Identifier: GPL-3.0-or-later
use GlpiPlugin\Devopsbridge\ConfigTab;
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\ProfileTab;
use Glpi\Plugin\Hooks;

define('PLUGIN_DEVOPSBRIDGE_VERSION', '1.0.1-dev');

function plugin_init_devopsbridge(): void
{
    global $PLUGIN_HOOKS;
    Plugin::registerClass(ConfigTab::class, ['addtabon' => 'Config']);
    Plugin::registerClass(ConnectionRecord::class);
    Plugin::registerClass(ProfileTab::class, ['addtabon' => 'Profile']);
    Plugin::registerClass(GlpiPlugin\Devopsbridge\TicketTab::class, ['addtabon' => 'Ticket']);
    Plugin::registerClass(GlpiPlugin\Devopsbridge\TaskTemplateRecord::class);
    \Glpi\Http\Firewall::addPluginStrategyForLegacyScripts(
        'devopsbridge',
        '#^/front/connections.php$#',
        \Glpi\Http\Firewall::STRATEGY_ADMIN_ACCESS
    );
    \Glpi\Http\Firewall::addPluginStrategyForLegacyScripts(
        'devopsbridge',
        '#^/front/(ticket|ticket-flow)\.php$#',
        \Glpi\Http\Firewall::STRATEGY_CENTRAL_ACCESS
    );
    \Glpi\Http\Firewall::addPluginStrategyForLegacyScripts(
        'devopsbridge',
        '#^/front/templates.php$#',
        \Glpi\Http\Firewall::STRATEGY_CENTRAL_ACCESS
    );
    $PLUGIN_HOOKS[Hooks::SECURED_FIELDS]['devopsbridge'] = [
        'glpi_plugin_devopsbridge_connectionrecords.credential',
        'glpi_plugin_devopsbridge_worknodes.payload',
        'glpi_plugin_devopsbridge_tasktemplaterecords.payload',
        'glpi_plugin_devopsbridge_remoteroots.payload',
        'glpi_plugin_devopsbridge_observations.payload',
        'glpi_plugin_devopsbridge_ticketdrafts.payload',
    ];
    \Glpi\Http\Firewall::addPluginStrategyForLegacyScripts(
        'devopsbridge',
        '#^/front/(links|authorization|observe|dashboard)\.php$#',
        \Glpi\Http\Firewall::STRATEGY_CENTRAL_ACCESS
    );
    $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['devopsbridge'] = Session::getCurrentInterface() === 'central'
        && GlpiPlugin\Devopsbridge\Rights::allowed(GlpiPlugin\Devopsbridge\Rights::VIEW)
        ? ['js/ticket-flow.js?revision=' . hash_file('sha256', __DIR__ . '/public/js/ticket-flow.js')] : [];
    if (Session::haveRight('config', UPDATE)) {
        $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['devopsbridge'][] = 'js/plugin-links.js';
        if (GlpiPlugin\Devopsbridge\Rights::allowed(GlpiPlugin\Devopsbridge\Rights::CONFIGURE)) {
            $PLUGIN_HOOKS[Hooks::CONFIG_PAGE]['devopsbridge'] = 'front/config.php';
            $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['devopsbridge'][] = 'js/connections.js';
        }
    }
}

function plugin_version_devopsbridge(): array
{
    return [
        'name' => 'DevOps Bridge',
        'version' => PLUGIN_DEVOPSBRIDGE_VERSION,
        'author' => 'ASOTECH',
        'license' => 'GPL-3.0-or-later',
        'homepage' => 'https://github.com/kenllyacosta/glpi-devopsbridge',
        'requirements' => ['glpi' => ['min' => '12.0.3', 'max' => '12.0.4']],
    ];
}

function plugin_devopsbridge_check_prerequisites(): bool
{
    return PHP_VERSION_ID >= 80300
        && PHP_VERSION_ID < 80600
        && PHP_INT_SIZE === 8
        && extension_loaded('curl')
        && extension_loaded('mbstring')
        && defined('GLPI_VERSION')
        && GLPI_VERSION === '12.0.3';
}

function plugin_devopsbridge_check_config(): bool
{
    return true;
}
