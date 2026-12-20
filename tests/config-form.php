<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Isolated adapter policy test. These stubs do not demonstrate native GLPI execution.
namespace Glpi\Application\View {
    final class TemplateRenderer
    {
        public static array $render = [];

        public static function getInstance(): self
        {
            return new self();
        }

        public function display(string $template, array $values): void
        {
            self::$render = [$template, $values];
        }
    }
}

namespace {
    require dirname(__DIR__) . '/tools/bootstrap.php';
    const UPDATE = 2;
    const READ = 1;
    const ERROR = 1;

    function __(string $text, string $domain = ''): string
    {
        return $text;
    }

    class CommonGLPI
    {
    }

    class CommonDBTM extends CommonGLPI
    {
        public static function createTabEntry(string $text, string $icon = ''): string
        {
            return $text;
        }
    }

    class Config extends CommonGLPI
    {
        public static function getConfigurationValues(string $context): array
        {
            return [];
        }
    }

    final class Session
    {
        public static bool $allowed = false;
        public static array $messages = [];

        public static function getCurrentInterface(): string
        {
            return 'central';
        }

        public static function haveRight(string $right, int $level): bool
        {
            return self::$allowed;
        }

        public static function checkRight(string $right, int $level): void
        {
            if (!self::$allowed) {
                throw new RuntimeException('denied');
            }
        }

        public static function addMessageAfterRedirect(string $message, bool $reset, int $type): void
        {
            self::$messages[] = $message;
        }
    }

    use GlpiPlugin\Devopsbridge\ConfigTab;

    $checks = 0;
    function verify(bool $condition): void
    {
        global $checks;
        if (!$condition) {
            throw new RuntimeException('Configuration policy check failed');
        }
        ++$checks;
    }

    $tab = new ConfigTab();
    verify($tab->getTabNameForItem(new Config()) === '');
    verify(ConfigTab::displayTabContentForItem(new Config()) === false);
    verify(Glpi\Application\View\TemplateRenderer::$render === []);
    try {
        ConfigTab::configUpdate(['connect_timeout' => 12]);
        throw new LogicException('Unauthorized update accepted');
    } catch (RuntimeException $error) {
        verify($error->getMessage() === 'denied');
    }
    Session::$allowed = true;
    verify($tab->getTabNameForItem(new Config()) === 'DevOps Bridge');
    verify(ConfigTab::displayTabContentForItem(new CommonGLPI()) === false);
    verify(ConfigTab::displayTabContentForItem(new Config()) === true);
    verify(Glpi\Application\View\TemplateRenderer::$render[0] === '@devopsbridge/config.html.twig');
    $values = ConfigTab::configUpdate(['connect_timeout' => '12', 'request_timeout' => '40', 'token' => 'synthetic']);
    verify($values['connect_timeout'] === 12 && !array_key_exists('token', $values));
    verify(ConfigTab::configUpdate(['request_timeout' => '-1']) === []);
    verify(count(Session::$messages) === 1);
    echo "PASS: $checks isolated configuration policy checks (GLPI APIs stubbed).\n";
}
