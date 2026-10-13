<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * In-memory Repository for tests and previews. Fill the public arrays.
 *
 * @phpstan-import-type Group from Repository
 * @phpstan-import-type Product from Repository
 * @phpstan-import-type Currency from Repository
 */
final class ArrayRepository implements Repository
{
    /** @var array<string,string> */
    public array $settings = [];
    /** @var array{companyName:string, systemUrl:string, routeMode:string} */
    public array $site = ['companyName' => 'Example Host', 'systemUrl' => 'https://www.example.com/', 'routeMode' => 'rewrite'];
    /** @var Currency|null */
    public ?array $currency = ['id' => 1, 'code' => 'USD', 'prefix' => '$', 'suffix' => '', 'format' => 2];
    /** @var list<Group> */
    public array $groups = [];
    /** @var list<Product> */
    public array $products = [];
    /** @var array<int, array<int, array<string,string>>> currency id => product id => cycle => amount */
    public array $pricing = [];
    /** @var list<array{id:int, date:string, title:string}> */
    public array $announcements = [];
    /** @var list<array{id:int, title:string, category:string}> */
    public array $articles = [];
    /** @var array<string,string> */
    public array $state = [];

    public function settings(): array
    {
        return $this->settings;
    }

    public function site(): array
    {
        return $this->site;
    }

    public function defaultCurrency(): ?array
    {
        return $this->currency;
    }

    public function productGroups(): array
    {
        return $this->groups;
    }

    public function products(): array
    {
        return $this->products;
    }

    public function productPricing(int $currencyId): array
    {
        return $this->pricing[$currencyId] ?? [];
    }

    public function announcements(int $limit): array
    {
        return array_slice($this->announcements, 0, max(0, $limit));
    }

    public function knowledgebaseArticles(int $limit): array
    {
        return array_slice($this->articles, 0, max(0, $limit));
    }

    public function state(string $name): ?string
    {
        return $this->state[$name] ?? null;
    }

    public function saveState(string $name, string $value): void
    {
        $this->state[$name] = $value;
    }

    /**
     * Test helper: a visible group.
     *
     * @return Group
     */
    public static function group(int $id, string $name, string $slug, string $headline = '', bool $hidden = false, int $order = 0): array
    {
        return ['id' => $id, 'name' => $name, 'slug' => $slug, 'headline' => $headline, 'tagline' => '', 'hidden' => $hidden, 'order' => $order];
    }

    /**
     * Test helper: a visible recurring product.
     *
     * @return Product
     */
    public static function product(int $id, int $groupId, string $name, string $slug, string $groupSlug, string $short = '', string $payType = 'recurring', bool $hidden = false, bool $retired = false): array
    {
        return ['id' => $id, 'groupId' => $groupId, 'name' => $name, 'slug' => $slug, 'groupSlug' => $groupSlug, 'payType' => $payType, 'hidden' => $hidden, 'retired' => $retired, 'tagline' => '', 'shortDescription' => $short, 'order' => 0];
    }
}
