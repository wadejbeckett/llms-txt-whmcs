<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\PageOverrides;
use LlmsTxt\UrlBuilder;
use PHPUnit\Framework\TestCase;

final class PageOverridesTest extends TestCase
{
    public function testTitlesDescriptionsAndExclusions(): void
    {
        $o = new PageOverrides("# comment\n/help | Help | How to reach us\nhttps://www.example.com/about | About\n!/legal/*\n!*cart.php*\n\n", new UrlBuilder('https://www.example.com/'));
        self::assertSame(['title' => 'Help', 'description' => 'How to reach us'], $o->page('https://www.example.com/help/'));
        self::assertSame(['title' => 'About', 'description' => ''], $o->page('https://www.example.com/about'));
        self::assertNull($o->page('https://www.example.com/other'));
        self::assertTrue($o->excluded('https://www.example.com/legal/terms'));
        self::assertTrue($o->excluded('https://www.example.com/cart.php?a=add'));
        self::assertFalse($o->excluded('https://www.example.com/legal'));
    }
}
