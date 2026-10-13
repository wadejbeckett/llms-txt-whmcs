<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** Checks a rendered file against the llms.txt format (https://llmstxt.org/, v2). */
final class Linter
{
    private const ITEM = '/^[-*+] \[(?:[^\]\\\\]|\\\\.)+\]\(([^()\s]+)\)(?::\s+\S.*)?$/u';

    /** @return array{errors: list<string>, warnings: list<string>} */
    public static function check(string $content): array
    {
        $errors = [];
        $warnings = [];
        $lines = preg_split('/\R/', preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content) ?: [];
        $nonBlank = array_values(array_filter($lines, static fn (string $l): bool => trim($l) !== ''));
        if ($nonBlank === []) {
            return ['errors' => ['The file is empty.'], 'warnings' => []];
        }
        if (preg_match('/^# \S/', $nonBlank[0]) !== 1) {
            $errors[] = 'The file must start with an H1 ("# Site name"); it starts with: ' . Text::truncate($nonBlank[0], 60);
        }
        if (!isset($nonBlank[1]) || !str_starts_with($nonBlank[1], '>')) {
            $warnings[] = 'No blockquote summary after the H1 (set the Summary setting or write "> …" in the template).';
        }
        $h1 = 0;
        $inList = false;
        $seen = [];
        foreach ($lines as $number => $line) {
            $n = $number + 1;
            if (preg_match('/^(#{1,6})\s/', $line, $m) === 1) {
                $level = strlen($m[1]);
                if ($level === 1 && ++$h1 > 1) {
                    $warnings[] = "Line $n: a second H1; the format has exactly one.";
                }
                if ($level >= 3) {
                    $warnings[] = "Line $n: heading level $level; the format uses only H1 and H2 sections.";
                }
                $inList = $level === 2;
                continue;
            }
            if (!$inList || preg_match('/^[-*+] /', $line) !== 1) {
                continue;
            }
            if (preg_match(self::ITEM, $line, $item) !== 1) {
                $warnings[] = "Line $n: a list item in a section should be \"- [name](url)\" with optional \": notes\".";
                continue;
            }
            $url = $item[1];
            if (preg_match('#^https?://#i', $url) !== 1) {
                $warnings[] = "Line $n: the link $url is not an absolute http(s) URL.";
            }
            $key = UrlBuilder::key($url);
            if (isset($seen[$key])) {
                $warnings[] = "Line $n: $url is already linked on line {$seen[$key]}.";
            } else {
                $seen[$key] = $n;
            }
        }
        return ['errors' => $errors, 'warnings' => $warnings];
    }
}
