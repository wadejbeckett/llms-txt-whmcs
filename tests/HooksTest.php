<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\ArrayRepository;
use LlmsTxt\Hooks;
use LlmsTxt\Module;
use LlmsTxt\Tests\Support\FakeFetcher;
use LlmsTxt\Tests\Support\Fixtures;
use LlmsTxt\Tests\Support\WhmcsCalls;
use PHPUnit\Framework\TestCase;

final class HooksTest extends TestCase
{
    private string $dir;
    private ArrayRepository $repo;

    protected function setUp(): void
    {
        WhmcsCalls::reset();
        $this->dir = Fixtures::tempDir();
        $this->repo = Fixtures::repository();
        $this->repo->settings = ['sitemap' => ''];
        Hooks::$factory = fn (): Module => new Module($this->repo, new FakeFetcher(), $this->dir);
    }

    protected function tearDown(): void
    {
        Hooks::$factory = null;
        Fixtures::removeDir($this->dir);
    }

    public function testHooksFileRegistersTheDocumentedHookPoints(): void
    {
        require __DIR__ . '/../modules/addons/llmstxt/hooks.php';
        self::assertSame(
            ['DailyCronJob', 'AfterCronJob', 'ProductEdit', 'ProductDelete', 'AnnouncementAdd', 'AnnouncementEdit'],
            array_column(WhmcsCalls::$hooks, 'hook'),
        );
    }

    public function testChangeMarksStaleAndAfterCronRegeneratesOnce(): void
    {
        Hooks::afterCron();
        self::assertFileDoesNotExist($this->dir . '/llms.txt');
        Hooks::changed();
        self::assertSame('1', $this->repo->state('stale'));
        Hooks::afterCron();
        self::assertFileExists($this->dir . '/llms.txt');
        self::assertSame('cron:changed', json_decode((string) $this->repo->state('last_run'), true)['trigger']);
        self::assertSame('0', $this->repo->state('stale'));
    }

    public function testDailyCronAlwaysRegenerates(): void
    {
        Hooks::dailyCron();
        self::assertFileExists($this->dir . '/llms.txt');
    }

    public function testFailuresAreLoggedNotThrown(): void
    {
        Hooks::$factory = static function (): Module {
            throw new \RuntimeException('database down');
        };
        Hooks::dailyCron();
        self::assertSame(['llms.txt: daily cron: RuntimeException: database down'], WhmcsCalls::$activity);
    }
}
