<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\Linter;
use PHPUnit\Framework\TestCase;

final class LinterTest extends TestCase
{
    public function testAValidFileIsClean(): void
    {
        $file = "\xEF\xBB\xBF# Site\n\n> Summary.\n\nSome prose.\n\n- a prose list is fine before any H2\n\n## Docs\n\n- [A \\[x\\]](https://example.com/a): notes\n- [B](https://example.com/b)\n\n## Optional\n\n- [C](https://example.com/c)\n";
        self::assertSame(['errors' => [], 'warnings' => []], Linter::check($file));
    }

    public function testMissingH1IsAnError(): void
    {
        self::assertNotSame([], Linter::check("## Docs\n- [A](https://example.com/a)\n")['errors']);
        self::assertSame(['The file is empty.'], Linter::check("\n \n")['errors']);
    }

    public function testWarnings(): void
    {
        $file = "# Site\n\n## Docs\n\n- plain item\n- [Rel](/relative)\n- [A](https://example.com/a)\n- [A again](https://example.com/a/)\n\n### Deep\n\n# Second\n";
        $result = Linter::check($file);
        self::assertSame([], $result['errors']);
        $w = implode("\n", $result['warnings']);
        self::assertStringContainsString('No blockquote', $w);
        self::assertStringContainsString('Line 5: a list item', $w);
        self::assertStringContainsString('/relative is not an absolute', $w);
        self::assertStringContainsString('already linked on line 7', $w);
        self::assertStringContainsString('heading level 3', $w);
        self::assertStringContainsString('second H1', $w);
    }
}
