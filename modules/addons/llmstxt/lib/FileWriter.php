<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** Atomic file replacement: a temporary file in the same directory, then rename(). */
final class FileWriter
{
    /**
     * @return 'written'|'unchanged'
     * @throws \RuntimeException when the directory is missing or not writable, or a step fails
     */
    public static function write(string $path, string $content): string
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            throw new \RuntimeException("The output directory does not exist: $dir");
        }
        if (is_file($path) && @file_get_contents($path) === $content) {
            return 'unchanged';
        }
        if (!is_writable($dir)) {
            throw new \RuntimeException("The output directory is not writable by PHP: $dir");
        }
        $tmp = @tempnam($dir, '.llmstxt-');
        if ($tmp === false || dirname($tmp) !== $dir) {
            if (is_string($tmp)) {
                @unlink($tmp);
            }
            throw new \RuntimeException("Could not create a temporary file in $dir");
        }
        try {
            if (@file_put_contents($tmp, $content) !== strlen($content)) {
                throw new \RuntimeException("Could not write the temporary file $tmp");
            }
            @chmod($tmp, 0644);
            if (!@rename($tmp, $path)) {
                throw new \RuntimeException("Could not move the new file into place at $path");
            }
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
        return 'written';
    }
}
