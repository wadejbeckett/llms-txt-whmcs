<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\ArrayRepository;
use LlmsTxt\Module;
use LlmsTxt\Tests\Support\FakeFetcher;
use LlmsTxt\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class ModuleTest extends TestCase
{
    private string $dir;
    private ArrayRepository $repo;
    /** @var list<string> */
    private array $log = [];

    protected function setUp(): void
    {
        $this->dir = Fixtures::tempDir();
        $this->repo = Fixtures::repository();
        $this->repo->settings = ['summary' => 'Hosting.', 'sitemap' => ''];
        $this->log = [];
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->dir);
    }

    private function module(): Module
    {
        return new Module($this->repo, new FakeFetcher(), $this->dir, function (string $m): void {
            $this->log[] = $m;
        }, static fn (): int => 1_791_900_000);
    }

    public function testRegenerateWritesAndRecordsTheRun(): void
    {
        $run = $this->module()->regenerate('admin');
        self::assertSame('written', $run['status']);
        self::assertSame($this->dir . '/llms.txt', $run['path']);
        self::assertStringStartsWith("# Example Host\n\n> Hosting.\n", (string) file_get_contents($this->dir . '/llms.txt'));
        self::assertSame(hash('sha256', (string) file_get_contents($this->dir . '/llms.txt')), $this->repo->state('last_hash'));
        self::assertSame('written', $this->module()->lastRun()['status'] ?? null);
        self::assertSame(['written to ' . $this->dir . '/llms.txt (admin)'], $this->log);
        self::assertSame('unchanged', $this->module()->regenerate('cron:daily')['status']);
    }

    public function testErrorsKeepTheLastGoodFile(): void
    {
        $this->module()->regenerate('admin');
        $good = file_get_contents($this->dir . '/llms.txt');
        $this->repo->settings['template'] = "# X\n{{price product=999}}\n";
        $run = $this->module()->regenerate('cron:daily');
        self::assertSame('error', $run['status']);
        self::assertSame($good, file_get_contents($this->dir . '/llms.txt'));
        self::assertStringContainsString('not written (cron:daily)', $this->log[1]);
        self::assertSame(['Line 2: {{price product=999}} names a product that does not exist.'], $this->module()->lastRun()['errors'] ?? null);
    }

    public function testOutputDirectorySettingAndWriteFailure(): void
    {
        $this->repo->settings['output_dir'] = $this->dir . '/missing/';
        $module = $this->module();
        self::assertSame($this->dir . '/missing/llms.txt', $module->outputPath());
        $run = $module->regenerate('admin');
        self::assertSame('write_failed', $run['status']);
        self::assertStringContainsString('does not exist', $run['errors'][0]);
    }

    public function testNoOutputDirectoryIsAnError(): void
    {
        $run = (new Module($this->repo, new FakeFetcher(), ''))->regenerate('admin');
        self::assertSame('error', $run['status']);
        self::assertContains('No output directory: set one in the module settings.', $run['errors']);
    }

    public function testStaleFlagFollowsTheSetting(): void
    {
        $module = $this->module();
        self::assertFalse($module->isStale());
        $module->markStale();
        self::assertTrue($module->isStale());
        $module->regenerate('cron:changed');
        self::assertFalse($module->isStale());
        $this->repo->settings['regenerate_on_change'] = '';
        $module->markStale();
        self::assertFalse($module->isStale());
    }

    public function testRemoveFileOnlyWhenUnchangedSinceWritten(): void
    {
        $module = $this->module();
        self::assertSame('absent', $module->removeFile());
        $module->regenerate('admin');
        file_put_contents($this->dir . '/llms.txt', "# Edited by hand\n");
        self::assertSame('kept', $module->removeFile());
        self::assertFileExists($this->dir . '/llms.txt');
        $module->regenerate('admin');
        self::assertSame('removed', $module->removeFile());
        self::assertFileDoesNotExist($this->dir . '/llms.txt');
    }

    public function testHandWrittenFileWithoutHashIsKept(): void
    {
        file_put_contents($this->dir . '/llms.txt', "# Mine\n");
        self::assertSame('kept', $this->module()->removeFile());
    }
}
