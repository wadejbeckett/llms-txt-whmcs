<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** What one render needs about the site. */
final class RenderContext
{
    /** @param array{companyName:string, systemUrl:string, routeMode:string} $site */
    public function __construct(public readonly array $site, public readonly UrlBuilder $urls, public readonly Catalogue $catalogue)
    {
    }
}
