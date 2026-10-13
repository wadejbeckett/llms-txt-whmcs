<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** HTTP GET through PHP streams: short timeout, size cap, redirects followed, no exceptions. */
final class StreamFetcher implements Fetcher
{
    public function __construct(private int $timeout = 5, private int $maxBytes = 2_000_000)
    {
    }

    public function get(string $url): ?string
    {
        if (preg_match('#^https?://#i', $url) !== 1) {
            return null;
        }
        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => $this->timeout,
            'follow_location' => 1,
            'max_redirects' => 3,
            'ignore_errors' => true,
            'user_agent' => 'llms.txt-for-WHMCS/' . Module::VERSION,
        ]]);
        $handle = @fopen($url, 'rb', false, $context);
        if ($handle === false) {
            return null;
        }
        $meta = stream_get_meta_data($handle);
        $body = stream_get_contents($handle, $this->maxBytes);
        fclose($handle);
        $status = 0;
        foreach ($meta['wrapper_data'] ?? [] as $header) {
            if (is_string($header) && preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m) === 1) {
                $status = (int) $m[1]; // the last status line wins (after redirects)
            }
        }
        return $status === 200 && is_string($body) ? $body : null;
    }
}
