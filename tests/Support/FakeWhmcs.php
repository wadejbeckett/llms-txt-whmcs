<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests\Support {
    final class WhmcsCalls
    {
        /** @var list<array{hook:string, priority:int, callable:callable}> */
        public static array $hooks = [];
        /** @var list<string> */
        public static array $activity = [];
        /** @var list<string> */
        public static array $tokenChecks = [];

        public static function reset(): void
        {
            self::$hooks = [];
            self::$activity = [];
            self::$tokenChecks = [];
        }
    }
}

namespace {
    use LlmsTxt\Tests\Support\WhmcsCalls;

    if (!defined('WHMCS')) {
        define('WHMCS', true);
    }
    if (!function_exists('add_hook')) {
        function add_hook(string $hookPoint, int $priority, callable $function): void
        {
            WhmcsCalls::$hooks[] = ['hook' => $hookPoint, 'priority' => $priority, 'callable' => $function];
        }
    }
    if (!function_exists('logActivity')) {
        function logActivity(string $message, int $userId = 0): void
        {
            WhmcsCalls::$activity[] = $message;
        }
    }
    if (!function_exists('check_token')) {
        function check_token(string $namespace = 'WHMCS.default'): void
        {
            WhmcsCalls::$tokenChecks[] = $namespace;
        }
    }
    if (!function_exists('generate_token')) {
        function generate_token(string $type = 'form'): string
        {
            return '<input type="hidden" name="token" value="test-token">';
        }
    }
}
