<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\Text;
use PHPUnit\Framework\TestCase;

final class TextTest extends TestCase
{
    public function testCleanDecodesEntitiesStripsTagsAndCollapsesSpace(): void
    {
        self::assertSame("We've tried & tested", Text::clean("<p>We&#039;ve tried\n &amp;amp; tested</p>"));
        self::assertSame('One two', Text::clean('One<br>two'));
    }

    public function testLinkTextEscapesBrackets(): void
    {
        self::assertSame('Plan \[beta\]', Text::linkText('Plan [beta]'));
    }

    public function testTruncateCutsOnAWordBoundary(): void
    {
        self::assertSame('short', Text::truncate('short', 20));
        self::assertSame('alpha beta…', Text::truncate('alpha beta gamma delta', 16));
    }

    public function testHumanise(): void
    {
        self::assertSame('Remote support', Text::humanise('remote-support'));
        self::assertSame('Some Title', Text::humanise('Some-Title.html'));
        self::assertSame('', Text::humanise(''));
    }

    public function testItem(): void
    {
        self::assertSame('- [A](https://x.test/a)', Text::item('A', 'https://x.test/a'));
        self::assertSame('- [A](https://x.test/a): B & C', Text::item('A', 'https://x.test/a', 'B &amp; C'));
    }
}
