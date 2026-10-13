<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** Hook bodies. A failure is logged and never interrupts WHMCS. */
final class Hooks
{
    /** @var (\Closure(): Module)|null tests replace the module factory */
    public static ?\Closure $factory = null;

    public static function dailyCron(): void
    {
        self::guard('daily cron', static fn (Module $m) => $m->regenerate('cron:daily'));
    }

    public static function afterCron(): void
    {
        self::guard('cron', static function (Module $m): void {
            if ($m->isStale()) {
                $m->regenerate('cron:changed');
            }
        });
    }

    public static function changed(): void
    {
        self::guard('change hook', static fn (Module $m) => $m->markStale());
    }

    /** @param \Closure(Module): mixed $work */
    private static function guard(string $where, \Closure $work): void
    {
        try {
            $work(self::$factory !== null ? (self::$factory)() : Module::boot());
        } catch (\Throwable $e) {
            $message = 'llms.txt: ' . $where . ': ' . get_class($e) . ': ' . $e->getMessage();
            if (function_exists('logActivity')) {
                try {
                    logActivity($message);
                    return;
                } catch (\Throwable) {
                }
            }
            error_log($message);
        }
    }
}
