<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * Reads page URLs from a sitemap (urlset, or a sitemapindex followed one level). The source is a
 * path relative to the output directory, an absolute path, or a URL; a URL on this site whose
 * file exists in the output directory is read from disk. Only URLs on the site's host are kept.
 */
final class Sitemap
{
    private const MAX_CHILDREN = 20;

    /** @var list<string> */
    public array $warnings = [];

    public function __construct(private Fetcher $fetcher, private string $outputDir, private UrlBuilder $urls)
    {
    }

    /** @return list<string> */
    public function urls(string $source): array
    {
        $this->warnings = [];
        if (trim($source) === '') {
            return [];
        }
        $xml = $this->load($source);
        if ($xml === null) {
            $this->warnings[] = 'Sitemap could not be read: ' . $source;
            return [];
        }
        [$root, $locs] = $this->parse($xml, $source);
        if ($root === 'sitemapindex') {
            $pages = [];
            foreach (array_slice($locs, 0, self::MAX_CHILDREN) as $child) {
                $childXml = $this->load($child);
                if ($childXml === null) {
                    $this->warnings[] = 'Sitemap could not be read: ' . $child;
                    continue;
                }
                [$childRoot, $childLocs] = $this->parse($childXml, $child);
                if ($childRoot === 'urlset') {
                    array_push($pages, ...$childLocs);
                }
            }
            $locs = $pages;
        }
        $host = $this->urls->host();
        $seen = [];
        $out = [];
        foreach ($locs as $loc) {
            if (strtolower((string) parse_url($loc, PHP_URL_HOST)) !== $host) {
                continue;
            }
            $key = UrlBuilder::key($loc);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $out[] = $loc;
            }
        }
        return $out;
    }

    private function load(string $source): ?string
    {
        $source = trim($source);
        if (preg_match('#^https?://#i', $source) === 1) {
            if (strtolower((string) parse_url($source, PHP_URL_HOST)) === $this->urls->host()) {
                $local = $this->localPathFor((string) parse_url($source, PHP_URL_PATH));
                if ($local !== null) {
                    return $this->read($local);
                }
            }
            return $this->fetcher->get($source);
        }
        $path = str_starts_with($source, '/') ? $source : rtrim($this->outputDir, '/') . '/' . $source;
        return is_file($path) ? $this->read($path) : null;
    }

    /** A same-site sitemap URL's file in the output directory, when the site lives at the host root. */
    private function localPathFor(string $urlPath): ?string
    {
        $basePath = rtrim((string) parse_url($this->urls->base(), PHP_URL_PATH), '/');
        if ($basePath !== '' && !str_starts_with($urlPath, $basePath . '/')) {
            return null;
        }
        $relative = ltrim(substr($urlPath, strlen($basePath)), '/');
        if ($relative === '' || str_contains($relative, '..') || $this->outputDir === '') {
            return null;
        }
        $path = rtrim($this->outputDir, '/') . '/' . $relative;
        return is_file($path) ? $path : null;
    }

    private function read(string $path): ?string
    {
        $body = @file_get_contents($path);
        return is_string($body) ? $body : null;
    }

    /** @return array{0:string, 1:list<string>} root element name and the <loc> values */
    private function parse(string $xml, string $source): array
    {
        $previous = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $ok = $xml !== '' && $doc->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$ok || $doc->documentElement === null) {
            $this->warnings[] = 'Sitemap is not valid XML: ' . $source;
            return ['', []];
        }
        $locs = [];
        foreach ($doc->getElementsByTagName('loc') as $node) {
            $value = trim($node->textContent);
            if ($value !== '') {
                $locs[] = $value;
            }
        }
        return [$doc->documentElement->localName ?? '', $locs];
    }
}
