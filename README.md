# llms.txt for WHMCS

A WHMCS addon that generates [`/llms.txt`](https://llmstxt.org/) for a WHMCS site and keeps it current. The file is rendered from a Markdown template the administrator controls; tokens in the template fill in what WHMCS knows (the product catalogue with prices in the default currency, published announcements, public knowledgebase articles and the pages in the site's sitemap), so prices and links stay right without hand edits.

Licensed under the AGPL-3.0-or-later.

## What it produces

With the default template, a fresh install produces something like:

```markdown
# Example Host

> Example Host sells web hosting and cloud servers.

## Shared Hosting

- [Shared Hosting](https://www.example.com/store/shared): Hosting for small sites. From $5 a month.
- [Starter](https://www.example.com/store/shared/starter): One website, 20 GB of storage. $5 a month.
- [Business](https://www.example.com/store/shared/business): Five websites and 100 GB. $15 a month.

## Announcements

- [Scheduled maintenance](https://www.example.com/announcements/9/Scheduled-maintenance.html): 2 September 2026

## Pages

- [Home](https://www.example.com/)
- [About](https://www.example.com/about)
```

The format follows the llms.txt proposal (v2, August 2026): one H1, a blockquote summary, then H2 sections of `- [name](url): notes` links, with an optional `## Optional` section for links an agent may skip.

## How it works

- **Template.** One Markdown template (addon setting) is the whole file. Headings, the summary, hand-written descriptions, links to other `llms.txt` files (for example a knowledgebase hosted elsewhere) and the `Optional` section are written in plain Markdown. Tokens fill in the rest; see [Template tokens](#template-tokens).
- **Static file.** The result is written to `llms.txt` in the WHMCS root directory (or the configured output directory) as a plain file: the web server serves it, no PHP runs on the request and no rewrite rule is needed. The write is atomic (temporary file in the same directory, then `rename()`), the file gets mode 0644, and an unchanged result is not rewritten.
- **When it runs.** The daily cron (`DailyCronJob`) always regenerates. Saving a product or an announcement (`ProductEdit`, `ProductDelete`, `AnnouncementAdd`, `AnnouncementEdit`) marks the file stale, and the next cron run (`AfterCronJob`) regenerates it, so admin saves stay fast. Product groups, currencies and module settings have no WHMCS hook: the daily run or the **Regenerate now** button picks those up.
- **Errors keep the last good file.** A template that does not start with an H1, an unknown token, or a reference to a product or group that does not exist is an error: nothing is written, and the errors are shown on the addon page and in the activity log. Format problems (no summary, a relative link, a list item without a link, a repeated URL, a heading below H2) and an unreadable sitemap are warnings: the file is written and the warnings shown.
- **Only public data.** The module reads only what an anonymous visitor can already see: visible, non-retired products and groups, published announcements, knowledgebase articles that are not private and not in a hidden category, and the sitemap.

## Requirements

- WHMCS 9.x (8.x is untested)
- PHP 8.1 or newer with the `bcmath`, `dom` and `mbstring` extensions
- PHP must be able to write to the output directory (the WHMCS root by default)

## Install

1. Copy `modules/addons/llmstxt` into the WHMCS installation's `modules/addons/` directory.
2. Activate it under System Settings > Addon Modules. Activation creates one table, `mod_llmstxt_state`.
3. Press Configure, set the **Summary** (one or two sentences on what the business does), review the **Template**, and grant access to the admin roles that should use it.
4. Open Addons > llms.txt, press **Preview** and read the result and any warnings.
5. Press **Regenerate now**. From then on the cron keeps the file current.

If a hand-written `llms.txt` already exists, keep a copy before the first regeneration: the module replaces the file.

Deactivating the module drops its table and removes `llms.txt` only if the file is still exactly what the module last wrote; a file edited or replaced by hand is left in place.

## Configuration

| Setting | Key | Default | Meaning |
| --- | --- | --- | --- |
| Template | `template` | see below | The Markdown template. Empty means the default template. |
| Summary | `summary` | empty | Text for `{{site.summary}}`. When empty, the blockquote line is dropped and a warning shown. |
| Output directory | `output_dir` | empty | Where `llms.txt` is written. Empty means the WHMCS root (`ROOTDIR`). Set it when WHMCS lives in a subdirectory and the file belongs at the domain root, or to publish a subpath file (the format lets `/billing/llms.txt` describe `/billing/`). |
| Sitemap | `sitemap` | `sitemap.xml` | A path relative to the output directory, an absolute path or a URL. A `sitemapindex` is followed one level. A sitemap URL on the site's own host whose file exists in the output directory is read from disk. Only URLs on the site's host are used. |
| Page overrides | `page_overrides` | empty | One rule per line: `/path-or-URL \| Title \| Description` names a sitemap page; `!pattern` leaves matching pages out (`*` matches anything, tested against the full URL and the path). Lines starting with `#` are comments. |
| Fetch page titles | `fetch_titles` | off | Read each sitemap page's `<title>` and meta description over HTTP (5 second timeout, cached for a week in the module table; a " - Company name" suffix is removed). Off: the title comes from the last part of the URL ("remote-support" becomes "Remote support") and there is no description. |
| Drop .00 from whole prices | `trim_cents` | on | "$10 a month" instead of "$10.00 a month". |
| Free products show as | `free_text` | `free` | Price text for products set to Free in WHMCS, for example `quoted` when free products stand for quote-only services. |
| Regenerate after edits | `regenerate_on_change` | on | Mark the file stale when a product or announcement is saved. |

The template is stored in `tbladdonmodules.value` (a TEXT column, 64 KB, HTML-encoded by WHMCS), which leaves room for a template of a few tens of kilobytes.

### Default template

```markdown
# {{site.name}}

> {{site.summary}}

{{catalogue}}

## Announcements

{{announcements limit=10}}

## Knowledgebase

{{knowledgebase limit=100}}

## Pages

{{sitemap limit=200}}
```

A section left without list items is dropped together with its heading, so a site without a WHMCS knowledgebase simply has no Knowledgebase section.

## Template tokens

Inline tokens can appear anywhere in a line:

| Token | Becomes |
| --- | --- |
| `{{site.name}}` | The company name (General Settings). |
| `{{site.url}}` | The WHMCS System URL. |
| `{{site.summary}}` | The Summary setting. |
| `{{date}}` | Today's date, for example "13 October 2026". |
| `{{price product=ID}}` | The product's price in the default currency: the first enabled billing cycle (monthly, quarterly, semi-annually, annually, biennially, triennially), for example "$10 a month" or "$100 a year"; one-time products read "$50 once"; free products use the "Free products show as" text. |
| `{{price group=SLUG}}` | The lowest price among the group's visible products, compared per month. Free products count only when the group has nothing else. Groups accept a slug or an id. |
| `{{url product=ID}}`, `{{url group=SLUG}}` | The product's or group's store URL. |
| `{{name product=ID}}`, `{{name group=SLUG}}` | The product's or group's name. |

Block tokens must be alone on their line and expand to list items or sections:

| Token | Expands to |
| --- | --- |
| `{{catalogue}}` | One `##` section per visible product group: first the group's store page with its headline and "from" price, then each visible, non-retired product with its short description (or tagline) and price. `only=a,b` lists just those groups in that order (hidden groups allowed); `exclude=a,b` leaves groups out. |
| `{{groups}}` | One list item per visible group with its headline and "from" price, for a compact section. Takes `only=` and `exclude=` too. |
| `{{announcements limit=10}}` | The latest published announcements, newest first, with their dates. |
| `{{knowledgebase limit=100}}` | Public knowledgebase articles with their category. Nothing when the knowledgebase is empty. |
| `{{sitemap limit=200}}` | Every sitemap page that nothing else in the file links, in sitemap order. It is filled in last, so it never repeats a link from another section. |

A token naming a product or group that does not exist, or a price token for a product without a price in the default currency, is an error.

### A curated template

Sites with their own CMS pages (any theme) usually want their own sections and wording. Write them in the template and let the price tokens keep the numbers current:

```markdown
# {{site.name}}

> {{site.summary}}

The knowledgebase has its own index at https://docs.example.com/llms.txt.

## Hosting

- [Shared hosting](https://www.example.com/shared): from {{price group=shared}}, with SSH and Git on the larger plans.
- [Cloud servers]({{url group=cloud}}): self-managed, root access, from {{price group=cloud}}.

## Support

- [Help](https://www.example.com/help): email, chat or a client-area ticket.

## Announcements

{{announcements limit=5}}

## Optional

- [Terms of Service](https://www.example.com/terms-of-service)
- [Privacy Policy](https://www.example.com/privacy-policy)
```

## URLs

Store and announcement links follow the WHMCS "Friendly URLs" mode (`RouteUriPathMode`): `/store/group/product` (rewrite), `/index.php/store/…` (path info) or `/index.php?rp=/store/…` (basic). A product or group without a slug links to `cart.php`. Announcement and knowledgebase article links use WHMCS's own `getModRewriteFriendlyString()` for the title part when it exists; otherwise each character that is not an ASCII letter or digit becomes `-`, which is what WHMCS 9 produces for ASCII titles.

## Serving

The web server serves `llms.txt` as `text/plain`. Two optional additions, made in the web server or CDN configuration rather than by the module:

```apache
# Apache: declare UTF-8 and point every page at the file (llms.txt v2 discovery)
<Files "llms.txt">
    AddDefaultCharset utf-8
</Files>
Header append Link "</llms.txt>; rel=\"describedby\""
```

A CDN in front of the site may cache the file; purge it after a regeneration if the change must show at once.

## What has and has not been verified

Verified by the test suite: rendering, tokens, price formats, URL modes, the sitemap reader (including a sitemap index and refusal of external XML entities), page title extraction and caching, the linter, atomic writing, the error and stale-flag behaviour, the admin page, and the hook registrations. The integration test runs every database read and a full render against a copy of a WHMCS 9.0.8 database, and the module table in a scratch database.

Not yet observed on a running WHMCS: how often `AfterCronJob` fires (documented as after each cron run), the value of `ROOTDIR`, and `getModRewriteFriendlyString()` output for non-ASCII titles.

## Development

```bash
composer install
vendor/bin/phpunit --testsuite unit
vendor/bin/phpstan analyse --no-progress
```

The unit suite needs no database and no network. The integration suite (`tests/integration/`) is skipped unless `LLMSTXT_DB_NAME` names a copy of a WHMCS database; see the comment at the top of `tests/integration/CapsuleRepositoryTest.php` for the connection variables. It only reads that database; set `LLMSTXT_SCRATCH_DB` to an empty database to also test the module table.

See [CONTRIBUTING.md](CONTRIBUTING.md) for conventions and [SECURITY.md](SECURITY.md) for reporting security problems.

## Support this project

llms.txt for WHMCS is free software from Noiz. If it is useful to you, the main way to support its development is a donation in Monero (XMR):

```text
44BtMn9izxH8mK2yFbSdY6Di7TNobkLbnHdZ6gZQjukCME5vsNhtPRtH4TcVkDHKHLhSpAJbsjv8gCdYuSZVMpXgMkUC1hV
```

You can also help by reporting bugs, sending fixes or starring the repository.

## Licence

AGPL-3.0-or-later. See [LICENSE](LICENSE).
