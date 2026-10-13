<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * Titles and meta descriptions of the site's own pages, fetched over HTTP and cached in the state
 * table for a week, so the daily run does not crawl the site every time.
 */
final class PageTitles
{
    public const STATE_KEY = 'title_cache';
    private const SEPARATORS = [' - ', ' | ', ' – ', ' — ', ' :: ', ' · '];

    /** @var array<string, array{t:string, d:string, at:int}> */
    private array $cache = [];
    private bool $dirty = false;

    public function __construct(
        private Fetcher $fetcher,
        private Repository $repository,
        private string $siteName,
        private int $now,
        private int $ttlSeconds = 604800,
    ) {
        $raw = $repository->state(self::STATE_KEY);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            foreach ($decoded as $url => $entry) {
                if (is_string($url) && is_array($entry) && isset($entry['t'], $entry['d'], $entry['at'])) {
                    $this->cache[$url] = ['t' => (string) $entry['t'], 'd' => (string) $entry['d'], 'at' => (int) $entry['at']];
                }
            }
        }
    }

    /** @return array{title:string, description:string} empty strings when the page gave nothing */
    public function lookup(string $url): array
    {
        $key = UrlBuilder::key($url);
        $hit = $this->cache[$key] ?? null;
        if ($hit !== null && $this->now - $hit['at'] < $this->ttlSeconds) {
            return ['title' => $hit['t'], 'description' => $hit['d']];
        }
        $html = $this->fetcher->get($url);
        $found = $html === null ? ['title' => '', 'description' => ''] : self::extract($html, $this->siteName);
        $this->cache[$key] = ['t' => $found['title'], 'd' => $found['description'], 'at' => $this->now];
        $this->dirty = true;
        return $found;
    }

    public function save(): void
    {
        if ($this->dirty) {
            $this->repository->saveState(self::STATE_KEY, (string) json_encode($this->cache, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $this->dirty = false;
        }
    }

    /** @return array{title:string, description:string} */
    public static function extract(string $html, string $siteName): array
    {
        $title = '';
        if (preg_match('#<title\b[^>]*>(.*?)</title>#is', $html, $m) === 1) {
            $title = self::stripSiteName(Text::clean($m[1]), $siteName);
        }
        $description = '';
        if (preg_match_all('#<meta\b[^>]*>#is', $html, $metas) > 0) {
            foreach ($metas[0] as $tag) {
                if (preg_match('#\bname\s*=\s*["\']description["\']#i', $tag) === 1
                    && preg_match('#\bcontent\s*=\s*("([^"]*)"|\'([^\']*)\')#is', $tag, $c) === 1) {
                    $description = Text::clean(($c[2] ?? '') !== '' ? $c[2] : ($c[3] ?? ''));
                    break;
                }
            }
        }
        return ['title' => $title, 'description' => $description];
    }

    /** "Remote support - Example Host" → "Remote support"; a title that is only the site name stays. */
    public static function stripSiteName(string $title, string $siteName): string
    {
        $siteName = Text::clean($siteName);
        if ($siteName === '') {
            return $title;
        }
        foreach (self::SEPARATORS as $sep) {
            $suffix = $sep . $siteName;
            if (strlen($title) > strlen($suffix) && strcasecmp(substr($title, -strlen($suffix)), $suffix) === 0) {
                return trim(substr($title, 0, -strlen($suffix)));
            }
            $prefix = $siteName . $sep;
            if (strlen($title) > strlen($prefix) && strncasecmp($title, $prefix, strlen($prefix)) === 0) {
                return trim(substr($title, strlen($prefix)));
            }
        }
        return $title;
    }
}
