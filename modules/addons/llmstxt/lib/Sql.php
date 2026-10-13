<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** Read statements against the WHMCS schema (9.x). Every column is aliased to what CapsuleRepository reads. */
final class Sql
{
    public const SETTINGS = 'SELECT setting, value FROM tbladdonmodules WHERE module = ?';

    public const SITE = "SELECT setting, value FROM tblconfiguration WHERE setting IN ('CompanyName', 'SystemURL', 'RouteUriPathMode', 'Language')";

    public const DEFAULT_CURRENCY = 'SELECT id, code, prefix, suffix, format FROM tblcurrencies ORDER BY `default` DESC, id ASC LIMIT 1';

    public const GROUPS = 'SELECT id, name, slug, headline, tagline, hidden, `order` AS sort FROM tblproductgroups ORDER BY `order` ASC, id ASC';

    public const PRODUCTS = 'SELECT p.id, p.gid, p.name, p.slug AS own_slug, p.paytype, p.hidden, p.retired, p.tagline, p.short_description,'
        . ' p.`order` AS sort, s.slug AS active_slug, s.group_slug AS active_group_slug'
        . ' FROM tblproducts p'
        . ' LEFT JOIN tblproducts_slugs s ON s.id = (SELECT MAX(s2.id) FROM tblproducts_slugs s2 WHERE s2.product_id = p.id AND s2.active = 1)'
        . ' ORDER BY p.gid ASC, p.`order` ASC, p.id ASC';

    public const PRICING = "SELECT relid, monthly, quarterly, semiannually, annually, biennially, triennially FROM tblpricing WHERE type = 'product' AND currency = ?";

    public const ANNOUNCEMENTS = 'SELECT id, date, title FROM tblannouncements WHERE published = 1 AND parentid = 0 ORDER BY date DESC, id DESC LIMIT ?';

    public const KB_ARTICLES = "SELECT a.id, a.title, COALESCE(MIN(c.name), '') AS category"
        . ' FROM tblknowledgebase a'
        . ' LEFT JOIN tblknowledgebaselinks l ON l.articleid = a.id'
        . ' LEFT JOIN tblknowledgebasecats c ON c.id = l.categoryid'
        . " WHERE a.parentid = 0 AND (a.private IS NULL OR a.private = '' OR a.private = '0')"
        . " AND NOT EXISTS (SELECT 1 FROM tblknowledgebaselinks l2 JOIN tblknowledgebasecats c2 ON c2.id = l2.categoryid WHERE l2.articleid = a.id AND c2.hidden = 'on')"
        . ' GROUP BY a.id, a.title, a.`order`'
        . ' ORDER BY category ASC, a.`order` ASC, a.id ASC LIMIT ?';

    public const STATE_GET = 'SELECT value FROM mod_llmstxt_state WHERE name = ?';
}
