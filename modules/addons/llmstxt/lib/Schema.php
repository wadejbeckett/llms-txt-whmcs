<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

use WHMCS\Database\Capsule;

/** The module's one table: name/value state (last run, last written hash, stale flag, title cache). */
final class Schema
{
    public const STATE = 'mod_llmstxt_state';

    public static function install(): void
    {
        $schema = Capsule::schema();
        if ($schema->hasTable(self::STATE)) {
            return;
        }
        $schema->create(self::STATE, static function ($table): void {
            $table->string('name', 64)->primary();
            $table->mediumText('value');
            $table->dateTime('updated_at')->nullable();
        });
    }

    public static function uninstall(): void
    {
        Capsule::schema()->dropIfExists(self::STATE);
    }
}
