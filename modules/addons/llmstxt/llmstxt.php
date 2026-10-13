<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

use LlmsTxt\Admin\Page;
use LlmsTxt\Module;
use LlmsTxt\Schema;
use LlmsTxt\Settings;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Bootstrap.php';

/** @return array<string, mixed> */
function llmstxt_config(): array
{
    return [
        'name' => 'llms.txt',
        'description' => 'Generates /llms.txt from a Markdown template filled with the product catalogue and prices, announcements, knowledgebase and sitemap pages, and keeps it current on the daily cron and after catalogue edits.',
        'version' => Module::VERSION,
        'author' => 'Noiz',
        'language' => 'english',
        'fields' => [
            'template' => ['FriendlyName' => 'Template', 'Type' => 'textarea', 'Rows' => '24', 'Cols' => '100', 'Default' => Settings::DEFAULT_TEMPLATE, 'Description' => 'Markdown with tokens; the token list is on the addon page (Addons > llms.txt). Empty means the default template.'],
            'summary' => ['FriendlyName' => 'Summary', 'Type' => 'text', 'Size' => '100', 'Default' => '', 'Description' => 'One or two sentences on what the business does, used by {{site.summary}} in the blockquote.'],
            'output_dir' => ['FriendlyName' => 'Output directory', 'Type' => 'text', 'Size' => '60', 'Default' => '', 'Description' => 'Where llms.txt is written. Empty means the WHMCS root directory.'],
            'sitemap' => ['FriendlyName' => 'Sitemap', 'Type' => 'text', 'Size' => '60', 'Default' => 'sitemap.xml', 'Description' => 'A path relative to the output directory, an absolute path or a URL. Used by {{sitemap}}. Empty for none.'],
            'page_overrides' => ['FriendlyName' => 'Page overrides', 'Type' => 'textarea', 'Rows' => '8', 'Cols' => '100', 'Default' => '', 'Description' => 'One per line. "/path | Title | Description" names a sitemap page; "!/pattern*" leaves pages out.'],
            'fetch_titles' => ['FriendlyName' => 'Fetch page titles', 'Type' => 'yesno', 'Description' => 'Read each sitemap page\'s title and meta description over HTTP (cached for a week). Off: titles come from the URL.'],
            'trim_cents' => ['FriendlyName' => 'Drop .00 from whole prices', 'Type' => 'yesno', 'Default' => 'yes', 'Description' => '"$10 a month" instead of "$10.00 a month".'],
            'free_text' => ['FriendlyName' => 'Free products show as', 'Type' => 'text', 'Size' => '20', 'Default' => 'free', 'Description' => 'The price text for products set to Free in WHMCS, for example "free" or "quoted".'],
            'regenerate_on_change' => ['FriendlyName' => 'Regenerate after edits', 'Type' => 'yesno', 'Default' => 'yes', 'Description' => 'Regenerate on the next cron run after a product or announcement is saved. The daily cron always regenerates.'],
        ],
    ];
}

/** @return array{status: string, description: string} */
function llmstxt_activate(): array
{
    try {
        Schema::install();
        return ['status' => 'success', 'description' => 'llms.txt activated. Open Addons > llms.txt, press Preview, then Regenerate now. The daily cron keeps the file current.'];
    } catch (\Throwable $e) {
        return ['status' => 'error', 'description' => 'llms.txt could not create its table: ' . $e->getMessage()];
    }
}

/** @return array{status: string, description: string} */
function llmstxt_deactivate(): array
{
    try {
        $file = Module::boot()->removeFile();
        Schema::uninstall();
        $note = match ($file) {
            'removed' => 'The generated llms.txt was removed.',
            'kept' => 'llms.txt was kept because it differs from what the module last wrote.',
            default => 'There was no llms.txt to remove.',
        };
        return ['status' => 'success', 'description' => 'llms.txt deactivated. ' . $note];
    } catch (\Throwable $e) {
        return ['status' => 'error', 'description' => 'llms.txt deactivation problem: ' . $e->getMessage()];
    }
}

/** @param array<string, mixed> $vars */
function llmstxt_output(array $vars): void
{
    $moduleLink = (string) ($vars['modulelink'] ?? '');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        check_token('WHMCS.admin.default');
    }
    try {
        echo (new Page(Module::boot()))->render($moduleLink, $_GET, $_POST, (string) generate_token('form'));
    } catch (\Throwable $e) {
        echo '<div class="alert alert-danger">llms.txt could not show this page: ' . Page::e(get_class($e) . ': ' . $e->getMessage()) . '</div>';
    }
}
