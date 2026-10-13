<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

/**
 * Loads the module library. No autoloader on purpose: WHMCS modules are deployed by file copy
 * and must work without a Composer vendor directory. Keep this list in dependency order.
 */

require_once __DIR__ . '/Text.php';
require_once __DIR__ . '/UrlBuilder.php';
require_once __DIR__ . '/PriceFormatter.php';
require_once __DIR__ . '/Price.php';
require_once __DIR__ . '/Repository.php';
require_once __DIR__ . '/ArrayRepository.php';
require_once __DIR__ . '/Sql.php';
require_once __DIR__ . '/Schema.php';
require_once __DIR__ . '/CapsuleRepository.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Fetcher.php';
require_once __DIR__ . '/StreamFetcher.php';
require_once __DIR__ . '/Sitemap.php';
require_once __DIR__ . '/PageOverrides.php';
require_once __DIR__ . '/PageTitles.php';
require_once __DIR__ . '/Catalogue.php';
require_once __DIR__ . '/Result.php';
require_once __DIR__ . '/Linter.php';
require_once __DIR__ . '/RenderContext.php';
require_once __DIR__ . '/Generator.php';
require_once __DIR__ . '/FileWriter.php';
require_once __DIR__ . '/Module.php';
require_once __DIR__ . '/Hooks.php';
require_once __DIR__ . '/Admin/Page.php';
