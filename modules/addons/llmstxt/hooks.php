<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

use LlmsTxt\Hooks;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Bootstrap.php';

add_hook('DailyCronJob', 1, static function (): void {
    Hooks::dailyCron();
});
add_hook('AfterCronJob', 1, static function (): void {
    Hooks::afterCron();
});
foreach (['ProductEdit', 'ProductDelete', 'AnnouncementAdd', 'AnnouncementEdit'] as $llmstxtHook) {
    add_hook($llmstxtHook, 1, static function (): void {
        Hooks::changed();
    });
}
unset($llmstxtHook);
