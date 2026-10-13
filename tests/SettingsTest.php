<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\CapsuleRepository;
use LlmsTxt\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    public function testDefaultsWhenNothingWasSaved(): void
    {
        $s = Settings::fromArray([]);
        self::assertSame(Settings::DEFAULT_TEMPLATE, $s->template);
        self::assertSame('sitemap.xml', $s->sitemap);
        self::assertFalse($s->fetchTitles);
        self::assertTrue($s->trimCents);
        self::assertTrue($s->regenerateOnChange);
        self::assertSame('free', $s->freeText);
        self::assertSame('quoted', Settings::fromArray(['free_text' => ' quoted '])->freeText);
    }

    public function testSavedValues(): void
    {
        $s = Settings::fromArray(['template' => "# A\r\n", 'fetch_titles' => 'on', 'trim_cents' => '', 'regenerate_on_change' => '', 'output_dir' => ' /var/www ']);
        self::assertSame("# A\n", $s->template);
        self::assertTrue($s->fetchTitles);
        self::assertFalse($s->trimCents);
        self::assertFalse($s->regenerateOnChange);
        self::assertSame('/var/www', $s->outputDir);
        self::assertSame(Settings::DEFAULT_TEMPLATE, Settings::fromArray(['template' => "  \n"])->template);
    }

    public function testStoredSettingsAreDecodedOnce(): void
    {
        self::assertSame('# A & B {{price group=x}}', CapsuleRepository::decode('# A &amp; B {{price group=x}}'));
        self::assertSame('', CapsuleRepository::decode(null));
    }
}
