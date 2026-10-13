<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\Sitemap;
use LlmsTxt\Tests\Support\FakeFetcher;
use LlmsTxt\Tests\Support\Fixtures;
use LlmsTxt\UrlBuilder;
use PHPUnit\Framework\TestCase;

final class SitemapTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = Fixtures::tempDir();
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->dir);
    }

    public function testLocalFileKeepsSameHostUrlsOnceInOrder(): void
    {
        file_put_contents($this->dir . '/sitemap.xml', Fixtures::sitemap(
            'https://www.example.com/',
            'https://www.example.com/about',
            'https://elsewhere.test/page',
            'https://www.example.com/about/',
        ));
        $fetcher = new FakeFetcher();
        $s = new Sitemap($fetcher, $this->dir, new UrlBuilder('https://www.example.com/'));
        self::assertSame(['https://www.example.com/', 'https://www.example.com/about'], $s->urls('sitemap.xml'));
        self::assertSame([], $fetcher->requests);
        self::assertSame([], $s->warnings);
    }

    public function testSameSiteUrlIsReadFromDiskAndIndexIsFollowed(): void
    {
        file_put_contents($this->dir . '/sitemap_index.xml', '<?xml version="1.0"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            . '<sitemap><loc>https://www.example.com/main.xml</loc></sitemap>'
            . '<sitemap><loc>https://www.example.com/blog/sitemap.xml</loc></sitemap></sitemapindex>');
        file_put_contents($this->dir . '/main.xml', Fixtures::sitemap('https://www.example.com/help'));
        $fetcher = new FakeFetcher(['https://www.example.com/blog/sitemap.xml' => Fixtures::sitemap('https://www.example.com/blog/post')]);
        $s = new Sitemap($fetcher, $this->dir, new UrlBuilder('https://www.example.com/'));
        self::assertSame(['https://www.example.com/help', 'https://www.example.com/blog/post'], $s->urls('https://www.example.com/sitemap_index.xml'));
        self::assertSame(['https://www.example.com/blog/sitemap.xml'], $fetcher->requests);
    }

    public function testUnreadableAndInvalidSourcesWarn(): void
    {
        $s = new Sitemap(new FakeFetcher(['https://other.test/s.xml' => 'not xml <']), $this->dir, new UrlBuilder('https://www.example.com/'));
        self::assertSame([], $s->urls('missing.xml'));
        self::assertStringContainsString('could not be read', $s->warnings[0]);
        self::assertSame([], $s->urls('https://other.test/s.xml'));
        self::assertStringContainsString('not valid XML', $s->warnings[0]);
        self::assertSame([], $s->urls(''));
        self::assertSame([], $s->warnings);
    }

    public function testExternalEntitiesAreNotExpanded(): void
    {
        file_put_contents($this->dir . '/secret.txt', 'SECRET');
        file_put_contents($this->dir . '/sitemap.xml', '<?xml version="1.0"?><!DOCTYPE u [<!ENTITY x SYSTEM "file://' . $this->dir . '/secret.txt">]>'
            . '<urlset><url><loc>https://www.example.com/&x;</loc></url></urlset>');
        $s = new Sitemap(new FakeFetcher(), $this->dir, new UrlBuilder('https://www.example.com/'));
        foreach ($s->urls('sitemap.xml') as $url) {
            self::assertStringNotContainsString('SECRET', $url);
        }
    }
}
