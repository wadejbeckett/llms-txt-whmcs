<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\Admin\Page;
use LlmsTxt\ArrayRepository;
use LlmsTxt\Module;
use LlmsTxt\Tests\Support\FakeFetcher;
use LlmsTxt\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class AdminPageTest extends TestCase
{
    private string $dir;
    private ArrayRepository $repo;

    protected function setUp(): void
    {
        $this->dir = Fixtures::tempDir();
        $this->repo = Fixtures::repository();
        $this->repo->settings = ['sitemap' => '', 'summary' => '<script>alert(1)</script>'];
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->dir);
    }

    private function page(): Page
    {
        return new Page(new Module($this->repo, new FakeFetcher(), $this->dir));
    }

    public function testStatusBeforeAnyRun(): void
    {
        $html = $this->page()->render('addonmodules.php?module=llmstxt', [], [], '<input name="token">');
        self::assertStringContainsString('(not there yet)', $html);
        self::assertStringContainsString('Never', $html);
        self::assertStringContainsString('<input name="token">', $html);
        self::assertStringContainsString('addonmodules.php?module=llmstxt&amp;action=preview', $html);
        self::assertStringNotContainsString('Preview (not written)', $html);
    }

    public function testRegenerateAndPreviewEscapeContent(): void
    {
        $html = $this->page()->render('addonmodules.php?module=llmstxt', ['action' => 'preview'], ['action' => 'regenerate'], '');
        self::assertStringContainsString('llms.txt written.', $html);
        self::assertStringContainsString('Preview (not written)', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringContainsString('&gt; alert(1)', $html); // tags stripped from the summary, then escaped
        self::assertFileExists($this->dir . '/llms.txt');
    }

    public function testErrorsAreShown(): void
    {
        $this->repo->settings['template'] = "no heading {{nope}}\n";
        $html = $this->page()->render('m', ['action' => 'preview'], ['action' => 'regenerate'], '');
        self::assertStringContainsString('The file was not written.', $html);
        self::assertStringContainsString('unknown token {{nope}}', $html);
        self::assertStringContainsString('Errors: this would not be written.', $html);
    }
}
