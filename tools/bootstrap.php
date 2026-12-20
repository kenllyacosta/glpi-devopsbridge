<?php

// SPDX-License-Identifier: GPL-3.0-or-later
spl_autoload_register(static function (string $class): void {
    $prefix = 'GlpiPlugin\\Devopsbridge\\';
    if (str_starts_with($class, $prefix)) {
        $path = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    }
});
