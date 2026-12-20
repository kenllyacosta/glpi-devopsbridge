<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use CommonDBTM;

/** Read/search/history model. Mutations use the scoped, transactional catalog service. */
final class TaskTemplateRecord extends CommonDBTM
{
    public static string $rightname = Rights::CATALOG;

    public static function canView(): bool
    {
        return Rights::allowed(Rights::CATALOG);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canUpdate(): bool
    {
        return false;
    }

    public static function canDelete(): bool
    {
        return false;
    }

    public static function canPurge(): bool
    {
        return false;
    }

    public static function getTypeName($nb = 0)
    {
        return _n('Task template', 'Task templates', $nb, 'devopsbridge');
    }

    public static function getIcon()
    {
        return 'ti ti-list-check';
    }

    public static function getFormURL($full = true)
    {
        global $CFG_GLPI;
        return ($full ? ($CFG_GLPI['root_doc'] ?? '') : '') . '/plugins/devopsbridge/front/templates.php';
    }
}
