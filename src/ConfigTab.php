<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use CommonDBTM;
use CommonGLPI;
use Config;
use GlpiPlugin\Devopsbridge\Configuration\HttpSettings;
use Glpi\Application\View\TemplateRenderer;
use InvalidArgumentException;
use Session;

final class ConfigTab extends CommonDBTM
{
    public static string $rightname = 'config';
    protected static bool $notable = true;

    public static function getIcon()
    {
        return 'ti ti-git-branch';
    }

    public static function configUpdate($input)
    {
        Session::checkRight('config', UPDATE);
        Session::checkRight(Rights::CONFIGURE, READ);
        try {
            return HttpSettings::validate($input);
        } catch (InvalidArgumentException) {
            Session::addMessageAfterRedirect(
                __('Check the HTTP limits. The request timeout must be at least the connection timeout.', 'devopsbridge'),
                false,
                ERROR
            );
            return [];
        }
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        return $item instanceof Config && Session::haveRight('config', UPDATE) && Rights::allowed(Rights::CONFIGURE)
            ? self::createTabEntry(__('DevOps Bridge', 'devopsbridge'), icon: self::getIcon()) : '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        global $CFG_GLPI;
        if (!$item instanceof Config || !Session::haveRight('config', UPDATE) || !Rights::allowed(Rights::CONFIGURE)) {
            return false;
        }
        $stored = Config::getConfigurationValues('plugin:devopsbridge');
        try {
            $settings = HttpSettings::validate($stored);
        } catch (InvalidArgumentException) {
            $settings = HttpSettings::DEFAULTS;
        }
        TemplateRenderer::getInstance()->display('@devopsbridge/config.html.twig', [
            'canedit' => true,
            'settings' => $settings,
            'config_class' => self::class,
            'connections_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/connections.php',
            'dashboard_url' => ($CFG_GLPI['root_doc'] ?? '') . '/plugins/devopsbridge/front/dashboard.php',
        ]);
        return true;
    }
}
