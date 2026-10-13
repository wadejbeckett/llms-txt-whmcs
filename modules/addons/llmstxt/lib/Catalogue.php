<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * Product groups, products and their prices in the default currency, loaded once.
 *
 * @phpstan-import-type Group from Repository
 * @phpstan-import-type Product from Repository
 */
final class Catalogue
{
    /** @var array<int, Group> */
    private array $groups = [];
    /** @var array<int, Product> */
    private array $products = [];
    /** @var array<int, array<string,string>> */
    private array $pricing = [];

    public function __construct(Repository $repository, private UrlBuilder $urls, private ?PriceFormatter $formatter)
    {
        foreach ($repository->productGroups() as $group) {
            $this->groups[$group['id']] = $group;
        }
        foreach ($repository->products() as $product) {
            $this->products[$product['id']] = $product;
        }
        if ($formatter !== null) {
            $this->pricing = $repository->productPricing($formatter->currency()['id']);
        }
    }

    /** @return list<Group> visible groups in display order */
    public function visibleGroups(): array
    {
        $groups = array_values(array_filter($this->groups, static fn (array $g): bool => !$g['hidden']));
        usort($groups, static fn (array $a, array $b): int => [$a['order'], $a['id']] <=> [$b['order'], $b['id']]);
        return $groups;
    }

    /** @return list<Product> visible, not retired, in display order */
    public function visibleProducts(int $groupId): array
    {
        $products = array_values(array_filter(
            $this->products,
            static fn (array $p): bool => $p['groupId'] === $groupId && !$p['hidden'] && !$p['retired'],
        ));
        usort($products, static fn (array $a, array $b): int => [$a['order'], $a['id']] <=> [$b['order'], $b['id']]);
        return $products;
    }

    /**
     * By id or slug (case-insensitive).
     *
     * @return Group|null
     */
    public function group(string $ref): ?array
    {
        $ref = trim($ref);
        if (ctype_digit($ref) && isset($this->groups[(int) $ref])) {
            return $this->groups[(int) $ref];
        }
        foreach ($this->groups as $group) {
            if ($group['slug'] !== '' && strcasecmp($group['slug'], $ref) === 0) {
                return $group;
            }
        }
        return null;
    }

    /** @return Product|null */
    public function product(string $ref): ?array
    {
        $ref = trim($ref);
        return ctype_digit($ref) ? ($this->products[(int) $ref] ?? null) : null;
    }

    /** @param Product $product */
    public function price(array $product): ?Price
    {
        if ($this->formatter === null) {
            return null;
        }
        return Price::fromPricing($product['payType'], $this->pricing[$product['id']] ?? []);
    }

    /**
     * The lowest price among the group's visible products. Free products count only when the group
     * has nothing else, so a group of paid plans with one free (often quote-only) item is not "from free".
     *
     * @param Group $group
     */
    public function fromPrice(array $group): ?Price
    {
        $best = null;
        $free = null;
        foreach ($this->visibleProducts($group['id']) as $product) {
            $price = $this->price($product);
            if ($price === null) {
                continue;
            }
            if ($price->cycle === 'free') {
                $free = $price;
            } elseif ($best === null || bccomp($price->monthlyEquivalent(), $best->monthlyEquivalent(), 4) < 0) {
                $best = $price;
            }
        }
        return $best ?? $free;
    }

    public function phrase(Price $price): string
    {
        return $this->formatter === null ? '' : $this->formatter->phrase($price);
    }

    /** @param Group $group */
    public function groupUrl(array $group): string
    {
        return $this->urls->group($group['id'], $group['slug']);
    }

    /** @param Product $product */
    public function productUrl(array $product): string
    {
        $groupSlug = $product['groupSlug'] !== '' ? $product['groupSlug'] : ($this->groups[$product['groupId']]['slug'] ?? '');
        return $this->urls->product($product['id'], $groupSlug, $product['slug']);
    }
}
