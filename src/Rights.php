<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use Session;

final class Rights
{
    public const VIEW = 'plugin_devopsbridge_view';
    public const CREATE = 'plugin_devopsbridge_create';
    public const LINK = 'plugin_devopsbridge_link';
    public const UNLINK = 'plugin_devopsbridge_unlink';
    public const SYNC = 'plugin_devopsbridge_sync';
    public const CONFIGURE = 'plugin_devopsbridge_configure';
    public const CATALOG = 'plugin_devopsbridge_catalog';
    public const HISTORY = 'plugin_devopsbridge_history';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::VIEW => __('View ticket integration', 'devopsbridge'),
            self::CREATE => __('Create work items', 'devopsbridge'),
            self::LINK => __('Link existing work items', 'devopsbridge'),
            self::UNLINK => __('Unlink work items', 'devopsbridge'),
            self::SYNC => __('Synchronize work items', 'devopsbridge'),
            self::CONFIGURE => __('Configure connections', 'devopsbridge'),
            self::CATALOG => __('Manage provider catalogs', 'devopsbridge'),
            self::HISTORY => __('View integration history', 'devopsbridge'),
        ];
    }

    public static function allowed(string $right): bool
    {
        return Session::getCurrentInterface() === 'central' && Session::haveRight($right, READ);
    }
}
