<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

/** Minimal WHMCS symbol stubs for PHPStan. Never deployed or executed. */

namespace WHMCS\Database {
    /** WHMCS's documented database entry point ("Interacting with the Database"); wraps Illuminate's Capsule Manager. */
    class Capsule
    {
        public static function table(string $table): mixed { return null; }
        public static function schema(): mixed { return null; }
        public static function connection(?string $name = null): mixed { return null; }
    }
}

namespace {
    function add_hook(string $hookPoint, int $priority, callable $function): void {}
    function logActivity(string $message, int $userId = 0): void {}
    function check_token(string $namespace = 'WHMCS.default'): void {}
    function generate_token(string $type = 'form'): string { return ''; }
    function getModRewriteFriendlyString(string $title): string { return $title; }
}
