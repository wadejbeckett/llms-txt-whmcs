<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests\Support;

use LlmsTxt\Fetcher;

/** Serves canned bodies by URL and records every request. */
final class FakeFetcher implements Fetcher
{
    /** @var list<string> */
    public array $requests = [];

    /** @param array<string,string> $bodies */
    public function __construct(public array $bodies = [])
    {
    }

    public function get(string $url): ?string
    {
        $this->requests[] = $url;
        return $this->bodies[$url] ?? null;
    }
}
