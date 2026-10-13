<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** The addon settings with their defaults, read from tbladdonmodules (already decoded). */
final class Settings
{
    public const DEFAULT_TEMPLATE = <<<'MD'
# {{site.name}}

> {{site.summary}}

{{catalogue}}

## Announcements

{{announcements limit=10}}

## Knowledgebase

{{knowledgebase limit=100}}

## Pages

{{sitemap limit=200}}
MD;

    public function __construct(
        public readonly string $template,
        public readonly string $summary,
        public readonly string $outputDir,
        public readonly string $sitemap,
        public readonly string $pageOverrides,
        public readonly bool $fetchTitles,
        public readonly bool $trimCents,
        public readonly bool $regenerateOnChange,
        public readonly string $freeText = 'free',
    ) {
    }

    /** @param array<string,string> $raw */
    public static function fromArray(array $raw): self
    {
        $template = str_replace("\r\n", "\n", $raw['template'] ?? '');
        return new self(
            trim($template) === '' ? self::DEFAULT_TEMPLATE : $template,
            trim($raw['summary'] ?? ''),
            trim($raw['output_dir'] ?? ''),
            trim($raw['sitemap'] ?? 'sitemap.xml'),
            str_replace("\r\n", "\n", $raw['page_overrides'] ?? ''),
            self::yes($raw['fetch_titles'] ?? '', false),
            self::yes($raw['trim_cents'] ?? '', true, isset($raw['trim_cents'])),
            self::yes($raw['regenerate_on_change'] ?? '', true, isset($raw['regenerate_on_change'])),
            trim($raw['free_text'] ?? '') === '' ? 'free' : trim($raw['free_text']),
        );
    }

    /**
     * WHMCS stores a ticked yes/no as "on" and an unticked one as "". A setting that was never
     * saved (absent) takes its default.
     */
    public static function yes(string $value, bool $default, bool $present = true): bool
    {
        if (!$present) {
            return $default;
        }
        return in_array(strtolower(trim($value)), ['on', 'yes', '1', 'true'], true);
    }
}
