<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\Module;
use LlmsTxt\Settings;
use PHPUnit\Framework\TestCase;

/** The WHMCS entry points in llmstxt.php that do not need a database. */
final class ModuleFileTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../modules/addons/llmstxt/llmstxt.php';
    }

    public function testConfigDeclaresEveryFieldTheSettingsRead(): void
    {
        $config = llmstxt_config();
        self::assertSame(Module::VERSION, $config['version']);
        self::assertSame(['template', 'summary', 'output_dir', 'sitemap', 'page_overrides', 'fetch_titles', 'trim_cents', 'free_text', 'regenerate_on_change'], array_keys($config['fields']));
        self::assertSame(Settings::DEFAULT_TEMPLATE, $config['fields']['template']['Default']);
    }

    public function testManifestMatchesTheModule(): void
    {
        $manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/addons/llmstxt/whmcs.json'), true);
        self::assertSame(Module::NAME, $manifest['name']);
        self::assertSame('AGPL-3.0-or-later', $manifest['license']);
    }
}
