<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * The "Page overrides" setting, one rule per line:
 *   /path-or-URL | Title | Description   gives a sitemap page its title and description
 *   !pattern                             leaves matching sitemap pages out ("*" matches anything)
 * Blank lines and lines starting with "#" are ignored.
 */
final class PageOverrides
{
    /** @var array<string, array{title:string, description:string}> */
    private array $pages = [];
    /** @var list<string> regular expressions */
    private array $excludes = [];

    public function __construct(string $text, private UrlBuilder $urls)
    {
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, '!')) {
                $pattern = trim(substr($line, 1));
                if ($pattern !== '') {
                    $this->excludes[] = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . '$#i';
                }
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 3));
            if ($parts[0] === '') {
                continue;
            }
            $this->pages[UrlBuilder::key($this->urls->absolute($parts[0]))] = [
                'title' => $parts[1] ?? '',
                'description' => $parts[2] ?? '',
            ];
        }
    }

    /** @return array{title:string, description:string}|null */
    public function page(string $url): ?array
    {
        return $this->pages[UrlBuilder::key($url)] ?? null;
    }

    /** A pattern matches the full URL or its path (with query). */
    public function excluded(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        $path = ($path === '' ? '/' : $path) . (is_string($query) ? '?' . $query : '');
        foreach ($this->excludes as $regex) {
            if (preg_match($regex, $url) === 1 || preg_match($regex, $path) === 1) {
                return true;
            }
        }
        return false;
    }
}
