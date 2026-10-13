<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * Renders the template into an llms.txt.
 *
 * Inline tokens: {{site.name}} {{site.url}} {{site.summary}} {{date}}
 *   {{price product=ID}} {{price group=SLUG|ID}} {{url …}} {{name …}}
 * Block tokens, alone on a line: {{catalogue only=… exclude=…}} {{groups only=… exclude=…}}
 *   {{announcements limit=N}} {{knowledgebase limit=N}} {{sitemap limit=N}}
 *
 * {{sitemap}} is rendered last and lists only pages nothing else in the file links. A section
 * whose list ends up empty is dropped with its heading.
 */
final class Generator
{
    public const BLOCKS = ['catalogue', 'groups', 'announcements', 'knowledgebase', 'sitemap'];
    private const TOKEN = '/\{\{\s*([a-z][a-z.]*)((?:\s+[a-z]+=[^\s}]*)*)\s*\}\}/i';
    private const SITEMAP_MARK = "\x00sitemap:";

    /** @var list<string> */
    private array $errors = [];
    /** @var list<string> */
    private array $warnings = [];

    public function __construct(
        private Repository $repository,
        private Settings $settings,
        private Fetcher $fetcher,
        private string $outputDir,
        private int $now,
    ) {
    }

    public function generate(): Result
    {
        $this->errors = [];
        $this->warnings = [];
        $site = $this->repository->site();
        if (trim($site['systemUrl']) === '') {
            return new Result('', ['WHMCS has no System URL (Setup > General Settings), so no link can be built.'], []);
        }
        $urls = new UrlBuilder($site['systemUrl'], $site['routeMode']);
        $currency = $this->repository->defaultCurrency();
        if ($currency === null) {
            $this->warnings[] = 'WHMCS has no currency, so no price can be shown.';
        }
        $catalogue = new Catalogue($this->repository, $urls, $currency === null ? null : new PriceFormatter($currency, $this->settings->trimCents, $this->settings->freeText));
        $context = new RenderContext($site, $urls, $catalogue);

        $out = [];
        $sitemaps = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $this->settings->template)) as $number => $line) {
            $n = $number + 1;
            if (preg_match('/^\s*' . substr(self::TOKEN, 1, -2) . '\s*$/i', $line, $m) === 1 && in_array(strtolower($m[1]), self::BLOCKS, true)) {
                $name = strtolower($m[1]);
                $attrs = $this->attributes($m[2], $n);
                if ($name === 'sitemap') {
                    $sitemaps[] = $attrs;
                    $out[] = self::SITEMAP_MARK . (count($sitemaps) - 1);
                    continue;
                }
                array_push($out, ...$this->block($name, $attrs, $context, $n));
                continue;
            }
            $out[] = $this->inline($line, $context, $n);
        }

        if ($sitemaps !== []) {
            $linked = self::linkedKeys(implode("\n", $out));
            $pages = $this->sitemapPages($urls, $site['companyName']);
            foreach ($out as $i => $line) {
                if (str_starts_with($line, self::SITEMAP_MARK)) {
                    $attrs = $sitemaps[(int) substr($line, strlen(self::SITEMAP_MARK))];
                    $limit = $this->limit($attrs, 200);
                    $items = [];
                    foreach ($pages as $key => $item) {
                        if (count($items) >= $limit) {
                            break;
                        }
                        if (!isset($linked[$key])) {
                            $items[] = $item;
                            $linked[$key] = true;
                        }
                    }
                    $out[$i] = implode("\n", $items);
                }
            }
        }

        $content = self::tidy(implode("\n", $out));
        $lint = Linter::check($content);
        return new Result(
            $content,
            array_values(array_unique(array_merge($this->errors, $lint['errors']))),
            array_values(array_unique(array_merge($this->warnings, $lint['warnings']))),
        );
    }

    /**
     * @param array<string,string> $attrs
     * @return list<string>
     */
    private function block(string $name, array $attrs, RenderContext $c, int $n): array
    {
        switch ($name) {
            case 'catalogue':
            case 'groups':
                $lines = [];
                foreach ($this->selectedGroups($attrs, $c, $n) as $group) {
                    $groupItem = Text::item($group['name'], $c->catalogue->groupUrl($group), $this->describe(
                        $group['headline'] !== '' ? $group['headline'] : $group['tagline'],
                        $c->catalogue->fromPrice($group),
                        $c,
                        'From ',
                    ));
                    if ($name === 'groups') {
                        $lines[] = $groupItem;
                        continue;
                    }
                    array_push($lines, '', '## ' . Text::clean($group['name']), '', $groupItem);
                    foreach ($c->catalogue->visibleProducts($group['id']) as $product) {
                        $lines[] = Text::item($product['name'], $c->catalogue->productUrl($product), $this->describe(
                            $product['shortDescription'] !== '' ? $product['shortDescription'] : $product['tagline'],
                            $c->catalogue->price($product),
                            $c,
                            '',
                        ));
                    }
                }
                return $lines;
            case 'announcements':
                $lines = [];
                foreach ($this->repository->announcements($this->limit($attrs, 10)) as $a) {
                    $time = strtotime($a['date']);
                    $lines[] = Text::item($a['title'], $c->urls->announcement($a['id'], $a['title']), $time === false ? '' : date('j F Y', $time));
                }
                return $lines;
            case 'knowledgebase':
                $lines = [];
                foreach ($this->repository->knowledgebaseArticles($this->limit($attrs, 100)) as $article) {
                    $lines[] = Text::item($article['title'], $c->urls->knowledgebaseArticle($article['id'], $article['title']), $article['category']);
                }
                return $lines;
        }
        return [];
    }

    private function inline(string $line, RenderContext $c, int $n): string
    {
        return preg_replace_callback(self::TOKEN, function (array $m) use ($c, $n): string {
            $name = strtolower($m[1]);
            $attrs = $this->attributes($m[2], $n);
            switch ($name) {
                case 'site.name':
                    return Text::clean($c->site['companyName']);
                case 'site.url':
                    return $c->urls->home();
                case 'site.summary':
                    return Text::clean($this->settings->summary);
                case 'date':
                    return date('j F Y', $this->now);
                case 'price':
                case 'url':
                case 'name':
                    return $this->reference($name, $attrs, $c, $n, $m[0]);
            }
            if (in_array($name, self::BLOCKS, true)) {
                $this->errors[] = "Line $n: {{" . $name . '}} must be on a line of its own.';
            } else {
                $this->errors[] = "Line $n: unknown token {$m[0]}.";
            }
            return '';
        }, $line) ?? $line;
    }

    /** @param array<string,string> $attrs */
    private function reference(string $name, array $attrs, RenderContext $c, int $n, string $token): string
    {
        if (isset($attrs['product'])) {
            $product = $c->catalogue->product($attrs['product']);
            if ($product === null) {
                $this->errors[] = "Line $n: $token names a product that does not exist.";
                return '';
            }
            if ($name === 'url') {
                return $c->catalogue->productUrl($product);
            }
            if ($name === 'name') {
                return Text::clean($product['name']);
            }
            $price = $c->catalogue->price($product);
        } elseif (isset($attrs['group'])) {
            $group = $c->catalogue->group($attrs['group']);
            if ($group === null) {
                $this->errors[] = "Line $n: $token names a product group that does not exist.";
                return '';
            }
            if ($name === 'url') {
                return $c->catalogue->groupUrl($group);
            }
            if ($name === 'name') {
                return Text::clean($group['name']);
            }
            $price = $c->catalogue->fromPrice($group);
        } else {
            $this->errors[] = "Line $n: $token needs product=ID or group=SLUG.";
            return '';
        }
        if ($price === null) {
            $this->errors[] = "Line $n: $token has no price in the default currency.";
            return '';
        }
        return $c->catalogue->phrase($price);
    }

    private function describe(string $text, ?Price $price, RenderContext $c, string $lead): string
    {
        $text = Text::truncate(Text::clean($text));
        if ($price === null) {
            return $text;
        }
        $phrase = $c->catalogue->phrase($price);
        if ($price->cycle === 'free') {
            $lead = ''; // "Free.", not "From free."
        }
        $phrase = $lead === '' ? mb_strtoupper(mb_substr($phrase, 0, 1)) . mb_substr($phrase, 1) : $lead . $phrase;
        return $text === '' ? $phrase . '.' : rtrim($text, " .") . '. ' . $phrase . '.';
    }

    /**
     * @param array<string,string> $attrs
     * @return list<array{id:int, name:string, slug:string, headline:string, tagline:string, hidden:bool, order:int}>
     */
    private function selectedGroups(array $attrs, RenderContext $c, int $n): array
    {
        $only = $this->groupIds($attrs['only'] ?? '', $c, $n);
        $exclude = $this->groupIds($attrs['exclude'] ?? '', $c, $n);
        if ($only !== []) {
            $groups = [];
            foreach ($only as $id) {
                $group = $c->catalogue->group((string) $id);
                if ($group !== null) {
                    $groups[] = $group; // "only" keeps the order given, and may name a hidden group
                }
            }
            return $groups;
        }
        return array_values(array_filter($c->catalogue->visibleGroups(), static fn (array $g): bool => !in_array($g['id'], $exclude, true)));
    }

    /** @return list<int> */
    private function groupIds(string $list, RenderContext $c, int $n): array
    {
        $ids = [];
        foreach (array_filter(array_map('trim', explode(',', $list)), static fn (string $s): bool => $s !== '') as $ref) {
            $group = $c->catalogue->group($ref);
            if ($group === null) {
                $this->errors[] = "Line $n: no product group \"$ref\".";
                continue;
            }
            $ids[] = $group['id'];
        }
        return $ids;
    }

    /** @return array<string,string> */
    private function attributes(string $raw, int $n): array
    {
        $attrs = [];
        foreach (preg_split('/\s+/', trim($raw)) ?: [] as $pair) {
            if ($pair === '') {
                continue;
            }
            [$key, $value] = explode('=', $pair, 2) + [1 => ''];
            $attrs[strtolower($key)] = $value;
        }
        return $attrs;
    }

    /** @param array<string,string> $attrs */
    private function limit(array $attrs, int $default): int
    {
        return isset($attrs['limit']) && ctype_digit($attrs['limit']) ? (int) $attrs['limit'] : $default;
    }

    /** @return array<string,string> URL key => list item, in sitemap order, excluded pages left out */
    private function sitemapPages(UrlBuilder $urls, string $siteName): array
    {
        $sitemap = new Sitemap($this->fetcher, $this->outputDir, $urls);
        $found = $sitemap->urls($this->settings->sitemap);
        array_push($this->warnings, ...$sitemap->warnings);
        $overrides = new PageOverrides($this->settings->pageOverrides, $urls);
        $titles = $this->settings->fetchTitles ? new PageTitles($this->fetcher, $this->repository, $siteName, $this->now) : null;
        $home = UrlBuilder::key($urls->home());
        $items = [];
        foreach ($found as $url) {
            if ($overrides->excluded($url)) {
                continue;
            }
            $override = $overrides->page($url);
            $title = $override['title'] ?? '';
            $description = $override['description'] ?? '';
            if (($title === '' || $description === '') && $titles !== null) {
                $fetched = $titles->lookup($url);
                $title = $title !== '' ? $title : $fetched['title'];
                $description = $description !== '' ? $description : $fetched['description'];
            }
            if ($title === '') {
                $title = UrlBuilder::key($url) === $home ? 'Home' : Text::humanise(basename((string) parse_url($url, PHP_URL_PATH)));
            }
            $items[UrlBuilder::key($url)] = Text::item($title === '' ? $url : $title, $url, Text::truncate(Text::clean($description)));
        }
        $titles?->save();
        return $items;
    }

    /** @return array<string,true> */
    private static function linkedKeys(string $content): array
    {
        $keys = [];
        if (preg_match_all('/\]\(([^()\s]+)\)/', $content, $m) > 0) {
            foreach ($m[1] as $url) {
                $keys[UrlBuilder::key($url)] = true;
            }
        }
        return $keys;
    }

    /** Drop empty blockquotes and empty H2 sections, collapse blank lines, end with one newline. */
    public static function tidy(string $content): string
    {
        $lines = array_values(array_filter(explode("\n", $content), static fn (string $l): bool => trim($l) !== '>'));
        $kept = [];
        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            if (preg_match('/^## /', $lines[$i]) === 1) {
                $j = $i + 1;
                while ($j < $count && trim($lines[$j]) === '') {
                    $j++;
                }
                if ($j >= $count || preg_match('/^#{1,2} /', $lines[$j]) === 1) {
                    $i = $j - 1; // empty section: skip the heading and its blank lines
                    continue;
                }
            }
            $kept[] = rtrim($lines[$i]);
        }
        $text = preg_replace("/\n{3,}/", "\n\n", implode("\n", $kept)) ?? '';
        return trim($text) . "\n";
    }
}
