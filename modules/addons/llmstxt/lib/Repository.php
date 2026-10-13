<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * The data seam. Production binds it to the WHMCS database (CapsuleRepository); tests use
 * ArrayRepository. Only what an anonymous visitor can already see is read. Text comes back
 * decoded from WHMCS's HTML-entity storage but otherwise raw (it may hold HTML).
 *
 * @phpstan-type Group array{id:int, name:string, slug:string, headline:string, tagline:string, hidden:bool, order:int}
 * @phpstan-type Product array{id:int, groupId:int, name:string, slug:string, groupSlug:string, payType:string, hidden:bool, retired:bool, tagline:string, shortDescription:string, order:int}
 * @phpstan-type Currency array{id:int, code:string, prefix:string, suffix:string, format:int}
 */
interface Repository
{
    /** @return array<string,string> this addon's settings from tbladdonmodules, decoded */
    public function settings(): array;

    /** @return array{companyName:string, systemUrl:string, routeMode:string} */
    public function site(): array;

    /** @return Currency|null */
    public function defaultCurrency(): ?array;

    /** @return list<Group> every product group in display order */
    public function productGroups(): array;

    /** @return list<Product> every product in display order; slug and groupSlug from the active product slug, '' when none */
    public function products(): array;

    /** @return array<int, array<string,string>> product id => cycle => amount (as stored, -1.00 = disabled) */
    public function productPricing(int $currencyId): array;

    /** @return list<array{id:int, date:string, title:string}> published announcements in the default language, newest first */
    public function announcements(int $limit): array;

    /** @return list<array{id:int, title:string, category:string}> public knowledgebase articles in the default language */
    public function knowledgebaseArticles(int $limit): array;

    public function state(string $name): ?string;

    public function saveState(string $name, string $value): void;
}
