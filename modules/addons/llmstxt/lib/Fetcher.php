<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** HTTP GET seam: the body of a 200 response, or null. */
interface Fetcher
{
    public function get(string $url): ?string;
}
