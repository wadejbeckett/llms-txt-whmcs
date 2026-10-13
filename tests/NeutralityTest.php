<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use PHPUnit\Framework\TestCase;

/** The module ships to any WHMCS: no environment-specific values, and every file is licensed. */
final class NeutralityTest extends TestCase
{
    /** @return list<string> */
    private static function moduleFiles(): array
    {
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__ . '/../modules', \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile()) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);
        return $files;
    }

    public function testNoHostNamesOrCurrencyCodesInTheModule(): void
    {
        foreach (self::moduleFiles() as $path) {
            $text = (string) file_get_contents($path);
            self::assertDoesNotMatchRegularExpression('/\.co\.za|\.ie\b|trinity|\bZAR\b/i', $text, $path);
        }
    }

    public function testEveryPhpFileHasTheSpdxHeader(): void
    {
        foreach (self::moduleFiles() as $path) {
            if (str_ends_with($path, '.php')) {
                self::assertStringContainsString('// SPDX-License-Identifier: AGPL-3.0-or-later', (string) file_get_contents($path), $path);
            }
        }
    }
}
