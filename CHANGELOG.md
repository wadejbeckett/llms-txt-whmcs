# Changelog

## 0.1.1

The add-on directory now includes the full AGPLv3 text for manual installations. The licence terms are unchanged.

## 0.1.0

First release.

- Generates `llms.txt` from a Markdown template with inline tokens (`site.*`, `date`, `price`, `url`, `name`) and block tokens (`catalogue`, `groups`, `announcements`, `knowledgebase`, `sitemap`).
- Prices in the default currency with the WHMCS currency format; one-time and free products; configurable text for free products.
- Sitemap source (file or URL, sitemap index followed one level) with page overrides, exclusions and optional title fetching with a week-long cache.
- Static file written atomically; errors keep the last good file; format checks against the llms.txt v2 proposal.
- Regenerates on the daily cron and on the next cron run after product or announcement edits; Preview and Regenerate now on the addon page.
