<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\UrlBuilder;
use PHPUnit\Framework\TestCase;

final class UrlBuilderTest extends TestCase
{
    public function testFriendlyUrlModes(): void
    {
        self::assertSame('https://www.example.com/store/cloud', (new UrlBuilder('https://www.example.com/', 'rewrite'))->group(6, 'cloud'));
        self::assertSame('https://www.example.com/index.php/store/cloud', (new UrlBuilder('https://www.example.com', 'acceptpathinfo'))->group(6, 'cloud'));
        self::assertSame('https://www.example.com/billing/index.php?rp=/store/cloud/cloud-1', (new UrlBuilder('https://www.example.com/billing/', 'basic'))->product(45, 'cloud', 'cloud-1'));
    }

    public function testMissingSlugsFallBackToCartLinks(): void
    {
        $u = new UrlBuilder('https://www.example.com/');
        self::assertSame('https://www.example.com/cart.php?gid=3', $u->group(3, ''));
        self::assertSame('https://www.example.com/cart.php?a=add&pid=9', $u->product(9, 'cloud', ''));
    }

    /** WHMCS 9.0.8 turns each space or punctuation mark into one "-" (observed on a live install). */
    public function testAnnouncementSlugMatchesWhmcs(): void
    {
        $u = new UrlBuilder('https://www.example.com/');
        self::assertSame('https://www.example.com/announcements/9/Planned-change--Secure-mail-login.html', $u->announcement(9, 'Planned change: Secure mail login'));
        self::assertSame('https://www.example.com/announcements/7/Mail-delivery-delay-.html', $u->announcement(7, 'Mail delivery delay.'));
        self::assertSame('Good-news-everyone----We-reached-a-new-milestone--new-services--and-more-', UrlBuilder::slug('Good news everyone! - We reached a new milestone, new services, and more!'));
        self::assertSame('https://www.example.com/knowledgebase/12/How-to-log-in.html', $u->knowledgebaseArticle(12, 'How to log in'));
    }

    public function testKeyNormalises(): void
    {
        self::assertSame('https://www.example.com/about', UrlBuilder::key('HTTPS://WWW.Example.com/about/#team'));
        self::assertSame('https://www.example.com/', UrlBuilder::key('https://www.example.com'));
        self::assertSame('https://www.example.com/index.php?rp=/store', UrlBuilder::key('https://www.example.com/index.php?rp=/store'));
    }

    public function testAbsoluteAndHost(): void
    {
        $u = new UrlBuilder('https://WWW.example.com/');
        self::assertSame('https://WWW.example.com/about', $u->absolute('/about'));
        self::assertSame('https://other.test/x', $u->absolute('https://other.test/x'));
        self::assertSame('www.example.com', $u->host());
    }
}
