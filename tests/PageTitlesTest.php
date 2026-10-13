<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\ArrayRepository;
use LlmsTxt\PageTitles;
use LlmsTxt\Tests\Support\FakeFetcher;
use PHPUnit\Framework\TestCase;

final class PageTitlesTest extends TestCase
{
    public function testExtractsTitleAndDescription(): void
    {
        $html = '<html><head><title>Remote Support - Example Host</title>'
            . '<meta content="We connect &amp; fix it." name="description"></head></html>';
        self::assertSame(['title' => 'Remote Support', 'description' => 'We connect & fix it.'], PageTitles::extract($html, 'Example Host'));
        self::assertSame(['title' => 'Example Host', 'description' => ''], PageTitles::extract('<title>Example Host</title>', 'Example Host'));
    }

    public function testStripsSiteNameEitherSide(): void
    {
        self::assertSame('About', PageTitles::stripSiteName('Example Host | About', 'Example Host'));
        self::assertSame('About', PageTitles::stripSiteName('About — example host', 'Example Host'));
        self::assertSame('About us', PageTitles::stripSiteName('About us', ''));
    }

    public function testCachesForAWeek(): void
    {
        $repo = new ArrayRepository();
        $fetcher = new FakeFetcher(['https://www.example.com/a' => '<title>A - X</title>']);
        $t = new PageTitles($fetcher, $repo, 'X', 1_000_000);
        self::assertSame('A', $t->lookup('https://www.example.com/a')['title']);
        self::assertSame('', $t->lookup('https://www.example.com/missing')['title']);
        $t->save();
        self::assertCount(2, $fetcher->requests);

        $fetcher->bodies['https://www.example.com/a'] = '<title>Changed - X</title>';
        $again = new PageTitles($fetcher, $repo, 'X', 1_000_000 + 86400);
        self::assertSame('A', $again->lookup('https://www.example.com/a')['title']);
        self::assertCount(2, $fetcher->requests);

        $later = new PageTitles($fetcher, $repo, 'X', 1_000_000 + 8 * 86400);
        self::assertSame('Changed', $later->lookup('https://www.example.com/a')['title']);
        self::assertCount(3, $fetcher->requests);
    }
}
