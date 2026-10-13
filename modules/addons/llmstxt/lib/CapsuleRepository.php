<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

use WHMCS\Database\Capsule;

/**
 * Production Repository on the WHMCS database through its documented Capsule entry point.
 * Reads are the Sql statements; the only write is the module's own state table.
 */
final class CapsuleRepository implements Repository
{
    public function settings(): array
    {
        $settings = [];
        foreach (self::select(Sql::SETTINGS, [Module::NAME]) as $row) {
            $settings[(string) $row->setting] = self::decode($row->value);
        }
        return $settings;
    }

    public function site(): array
    {
        $values = [];
        foreach (self::select(Sql::SITE) as $row) {
            $values[(string) $row->setting] = self::decode($row->value);
        }
        return [
            'companyName' => $values['CompanyName'] ?? '',
            'systemUrl' => $values['SystemURL'] ?? '',
            'routeMode' => $values['RouteUriPathMode'] ?? 'rewrite',
        ];
    }

    public function defaultCurrency(): ?array
    {
        $row = self::select(Sql::DEFAULT_CURRENCY)[0] ?? null;
        if ($row === null) {
            return null;
        }
        return [
            'id' => (int) $row->id,
            'code' => self::decode($row->code),
            'prefix' => self::decode($row->prefix),
            'suffix' => self::decode($row->suffix),
            'format' => (int) $row->format,
        ];
    }

    public function productGroups(): array
    {
        $groups = [];
        foreach (self::select(Sql::GROUPS) as $row) {
            $groups[] = [
                'id' => (int) $row->id,
                'name' => self::decode($row->name),
                'slug' => self::decode($row->slug),
                'headline' => self::decode($row->headline),
                'tagline' => self::decode($row->tagline),
                'hidden' => (bool) (int) $row->hidden,
                'order' => (int) $row->sort,
            ];
        }
        return $groups;
    }

    public function products(): array
    {
        $products = [];
        foreach (self::select(Sql::PRODUCTS) as $row) {
            $activeSlug = self::decode($row->active_slug);
            $products[] = [
                'id' => (int) $row->id,
                'groupId' => (int) $row->gid,
                'name' => self::decode($row->name),
                'slug' => $activeSlug !== '' ? $activeSlug : self::decode($row->own_slug),
                'groupSlug' => self::decode($row->active_group_slug),
                'payType' => self::decode($row->paytype),
                'hidden' => (bool) (int) $row->hidden,
                'retired' => (bool) (int) $row->retired,
                'tagline' => self::decode($row->tagline),
                'shortDescription' => self::decode($row->short_description),
                'order' => (int) $row->sort,
            ];
        }
        return $products;
    }

    public function productPricing(int $currencyId): array
    {
        $pricing = [];
        foreach (self::select(Sql::PRICING, [$currencyId]) as $row) {
            $cycles = [];
            foreach (array_keys(PriceFormatter::CYCLES) as $cycle) {
                $cycles[$cycle] = (string) $row->{$cycle};
            }
            $pricing[(int) $row->relid] = $cycles;
        }
        return $pricing;
    }

    public function announcements(int $limit): array
    {
        $items = [];
        foreach (self::select(Sql::ANNOUNCEMENTS, [max(0, $limit)]) as $row) {
            $items[] = ['id' => (int) $row->id, 'date' => (string) $row->date, 'title' => self::decode($row->title)];
        }
        return $items;
    }

    public function knowledgebaseArticles(int $limit): array
    {
        $items = [];
        foreach (self::select(Sql::KB_ARTICLES, [max(0, $limit)]) as $row) {
            $items[] = ['id' => (int) $row->id, 'title' => self::decode($row->title), 'category' => self::decode($row->category)];
        }
        return $items;
    }

    public function state(string $name): ?string
    {
        $row = self::select(Sql::STATE_GET, [$name])[0] ?? null;
        return $row === null ? null : (string) $row->value;
    }

    public function saveState(string $name, string $value): void
    {
        Capsule::table(Schema::STATE)->updateOrInsert(['name' => $name], ['value' => $value, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /** WHMCS HTML-encodes what admins type; decode once so output escapes exactly once. */
    public static function decode(mixed $value): string
    {
        return html_entity_decode(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * @param list<int|string> $bindings
     * @return list<object>
     */
    private static function select(string $sql, array $bindings = []): array
    {
        /** @var list<object> $rows */
        $rows = Capsule::connection()->select($sql, $bindings);
        return $rows;
    }
}
