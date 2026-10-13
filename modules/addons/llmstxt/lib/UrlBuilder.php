<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * Builds absolute client-area URLs the way WHMCS does for its three "Friendly URLs" modes
 * (tblconfiguration RouteUriPathMode): rewrite (/store/x), acceptpathinfo (/index.php/store/x)
 * and basic (/index.php?rp=/store/x).
 */
final class UrlBuilder
{
    private string $base;

    public function __construct(string $systemUrl, private string $mode = 'rewrite')
    {
        $this->base = rtrim(trim($systemUrl), '/');
    }

    public function base(): string
    {
        return $this->base;
    }

    public function home(): string
    {
        return $this->base . '/';
    }

    public function host(): string
    {
        return strtolower((string) parse_url($this->base, PHP_URL_HOST));
    }

    public function route(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        return match ($this->mode) {
            'acceptpathinfo' => $this->base . '/index.php' . $path,
            'basic' => $this->base . '/index.php?rp=' . $path,
            default => $this->base . $path,
        };
    }

    public function group(int $id, string $slug): string
    {
        return $slug === '' ? $this->base . '/cart.php?gid=' . $id : $this->route('/store/' . rawurlencode($slug));
    }

    public function product(int $id, string $groupSlug, string $slug): string
    {
        if ($groupSlug === '' || $slug === '') {
            return $this->base . '/cart.php?a=add&pid=' . $id;
        }
        return $this->route('/store/' . rawurlencode($groupSlug) . '/' . rawurlencode($slug));
    }

    public function announcement(int $id, string $title): string
    {
        return $this->route('/announcements/' . $id . '/' . self::slug($title) . '.html');
    }

    public function knowledgebaseArticle(int $id, string $title): string
    {
        return $this->route('/knowledgebase/' . $id . '/' . self::slug($title) . '.html');
    }

    /** An absolute URL as is; a path ("/about") on this site. */
    public function absolute(string $urlOrPath): string
    {
        $urlOrPath = trim($urlOrPath);
        if (preg_match('#^https?://#i', $urlOrPath) === 1) {
            return $urlOrPath;
        }
        return $this->base . '/' . ltrim($urlOrPath, '/');
    }

    /**
     * The title part of announcement and knowledgebase URLs. Inside WHMCS its own
     * getModRewriteFriendlyString() is used; otherwise each character that is not an ASCII letter
     * or digit becomes "-" with no collapsing ("Notice: ZIP" → "Notice--ZIP"), which matches what
     * WHMCS 9 produces for ASCII titles.
     */
    public static function slug(string $title): string
    {
        $title = Text::clean($title);
        if (function_exists('getModRewriteFriendlyString')) {
            $slug = getModRewriteFriendlyString($title);
            if (is_string($slug) && $slug !== '') {
                return $slug;
            }
        }
        return preg_replace('/[^A-Za-z0-9]/u', '-', $title) ?? $title;
    }

    /** Comparison key: lower-case scheme and host, no fragment, no trailing slash except the root. */
    public static function key(string $url): string
    {
        $parts = parse_url(trim($url));
        if ($parts === false || !isset($parts['host'])) {
            return trim($url);
        }
        $path = $parts['path'] ?? '/';
        if ($path !== '/' ) {
            $path = rtrim($path, '/');
        }
        if ($path === '') {
            $path = '/';
        }
        return strtolower(($parts['scheme'] ?? 'https') . '://' . $parts['host'])
            . (isset($parts['port']) ? ':' . $parts['port'] : '')
            . $path
            . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}
