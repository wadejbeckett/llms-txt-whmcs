<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** Turns WHMCS-stored text into safe single-line Markdown. */
final class Text
{
    /**
     * WHMCS stores admin-typed text HTML-encoded and some fields hold HTML. Decode entities (twice
     * covers double encoding), strip tags, collapse whitespace to single spaces.
     */
    public static function clean(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], ' ', $value));
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return trim($value);
    }

    /** Link text: brackets escaped so they cannot close the link early. */
    public static function linkText(string $value): string
    {
        return str_replace(['\\', '[', ']'], ['\\\\', '\\[', '\\]'], self::clean($value));
    }

    /** Cut at a word boundary to at most $max characters, adding an ellipsis when cut. */
    public static function truncate(string $value, int $max = 200): string
    {
        if (mb_strlen($value) <= $max) {
            return $value;
        }
        $cut = mb_substr($value, 0, $max - 1);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > (int) ($max / 2)) {
            $cut = mb_substr($cut, 0, $space);
        }
        return rtrim($cut, " ,;:.-") . '…';
    }

    /** "remote-support" → "Remote support"; "/announcements/9/Some-Title.html" → "Some Title". */
    public static function humanise(string $segment): string
    {
        $segment = rawurldecode($segment);
        $segment = preg_replace('/\.(html?|php)$/i', '', $segment) ?? $segment;
        $segment = trim(preg_replace('/[-_\s]+/u', ' ', $segment) ?? $segment);
        if ($segment === '') {
            return '';
        }
        return mb_strtoupper(mb_substr($segment, 0, 1)) . mb_substr($segment, 1);
    }

    /** One list item: "- [title](url): description" (the colon part only when there is a description). */
    public static function item(string $title, string $url, string $description = ''): string
    {
        $line = '- [' . self::linkText($title) . '](' . $url . ')';
        $description = self::clean($description);
        return $description === '' ? $line : $line . ': ' . $description;
    }
}
