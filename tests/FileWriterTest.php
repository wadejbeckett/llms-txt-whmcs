<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\FileWriter;
use LlmsTxt\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class FileWriterTest extends TestCase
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

    public function testWritesThenReportsUnchangedAndLeavesNoTemporaryFiles(): void
    {
        $path = $this->dir . '/llms.txt';
        self::assertSame('written', FileWriter::write($path, "# A\n"));
        self::assertSame("# A\n", file_get_contents($path));
        self::assertSame('0644', substr(sprintf('%o', fileperms($path)), -4));
        self::assertSame('unchanged', FileWriter::write($path, "# A\n"));
        self::assertSame('written', FileWriter::write($path, "# B\n"));
        self::assertSame(['llms.txt'], array_values(array_diff(scandir($this->dir) ?: [], ['.', '..'])));
    }

    public function testMissingDirectoryThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('does not exist');
        FileWriter::write($this->dir . '/nope/llms.txt', 'x');
    }

    public function testReadOnlyDirectoryThrowsAndKeepsTheOldFile(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            self::markTestSkipped('root can write to read-only directories');
        }
        $path = $this->dir . '/llms.txt';
        FileWriter::write($path, "# Old\n");
        chmod($this->dir, 0555);
        try {
            FileWriter::write($path, "# New\n");
            self::fail('Expected an exception');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('not writable', $e->getMessage());
        } finally {
            chmod($this->dir, 0755);
        }
        self::assertSame("# Old\n", file_get_contents($path));
    }
}
