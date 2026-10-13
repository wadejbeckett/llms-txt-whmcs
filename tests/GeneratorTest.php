<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\ArrayRepository;
use LlmsTxt\Generator;
use LlmsTxt\Result;
use LlmsTxt\Settings;
use LlmsTxt\Tests\Support\FakeFetcher;
use LlmsTxt\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class GeneratorTest extends TestCase
{
    private const NOW = 1_791_900_000; // 13 October 2026

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = Fixtures::tempDir();
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->dir);
    }

    /** @param array<string,string> $settings */
    private function render(array $settings, ?ArrayRepository $repo = null, ?FakeFetcher $fetcher = null): Result
    {
        $repo ??= Fixtures::repository();
        return (new Generator($repo, Settings::fromArray($settings), $fetcher ?? new FakeFetcher(), $this->dir, self::NOW))->generate();
    }

    public function testDefaultTemplateOnAFreshSite(): void
    {
        file_put_contents($this->dir . '/sitemap.xml', Fixtures::sitemap(
            'https://www.example.com/',
            'https://www.example.com/store/shared',
            'https://www.example.com/remote-support',
            'https://www.example.com/announcements/9/Planned-change--Secure-mail-login.html',
        ));
        $result = $this->render(['summary' => 'Example Host sells web hosting & cloud servers.']);
        $expected = <<<'MD'
# Example Host

> Example Host sells web hosting & cloud servers.

## Domains

- [Domains](https://www.example.com/store/domains): Register and transfer. Free.
- [DNS Only](https://www.example.com/store/domains/dns-only): Free.

## Shared Hosting

- [Shared Hosting](https://www.example.com/store/shared): Hosting for & small sites. From R85 a month.
- [Starter](https://www.example.com/store/shared/starter): One website, 20 GB of storage. R85 a month.
- [Business](https://www.example.com/store/shared/business): Five websites & 100 GB. R255 a month.

## Cloud

- [Cloud](https://www.example.com/store/cloud): From R1200 a year.
- [Cloud 1](https://www.example.com/store/cloud/cloud-1): One core, 1 GB. R154.39 a month.
- [Cloud Annual](https://www.example.com/store/cloud/cloud-annual): R1200 a year.

## Announcements

- [Planned change: Secure mail login](https://www.example.com/announcements/9/Planned-change--Secure-mail-login.html): 2 September 2025
- [Mail delivery delay.](https://www.example.com/announcements/7/Mail-delivery-delay-.html): 14 March 2025

## Pages

- [Home](https://www.example.com/)
- [Remote support](https://www.example.com/remote-support)

MD;
        self::assertSame([], $result->errors);
        self::assertSame([], $result->warnings);
        self::assertSame($expected, $result->content);
    }

    public function testEmptySummaryAndKnowledgebaseDropOut(): void
    {
        $result = $this->render(['sitemap' => '']);
        self::assertStringNotContainsString('>', explode("\n", $result->content)[2] ?? '');
        self::assertStringNotContainsString('## Knowledgebase', $result->content);
        self::assertStringNotContainsString('## Pages', $result->content);
        self::assertContains('No blockquote summary after the H1 (set the Summary setting or write "> …" in the template).', $result->warnings);
        self::assertSame([], $result->errors);
    }

    public function testKnowledgebaseWhenPresent(): void
    {
        $repo = Fixtures::repository();
        $repo->articles = [['id' => 12, 'title' => 'How to log in', 'category' => 'Getting started']];
        $result = $this->render(['template' => "# {{site.name}}\n\n## Knowledgebase\n\n{{knowledgebase}}\n"], $repo);
        self::assertStringContainsString("## Knowledgebase\n\n- [How to log in](https://www.example.com/knowledgebase/12/How-to-log-in.html): Getting started\n", $result->content);
    }

    public function testCuratedTemplateWithInlineTokens(): void
    {
        $template = <<<'MD'
# {{site.name}}

> Hosting from {{site.url}}.

The knowledgebase has its own index at https://docs.example.org/llms.txt.

## Hosting

- [Shared hosting]({{url group=shared}}): from {{price group=shared}}; Starter is {{price product=10}}.
- [{{name product=20}}]({{url product=20}}): {{price product=20}}.
- [DNS]({{url group=3}}): {{price product=30}}.

## Products

{{groups exclude=domains}}

## Optional

- [Terms](https://www.example.com/terms)
MD;
        $result = $this->render(['template' => $template, 'trim_cents' => '']);
        self::assertSame([], $result->errors);
        self::assertStringContainsString('> Hosting from https://www.example.com/.', $result->content);
        self::assertStringContainsString('- [Shared hosting](https://www.example.com/store/shared): from R85.00 a month; Starter is R85.00 a month.', $result->content);
        self::assertStringContainsString('- [Cloud 1](https://www.example.com/store/cloud/cloud-1): R154.39 a month.', $result->content);
        self::assertStringContainsString('- [DNS](https://www.example.com/store/domains): free.', $result->content);
        self::assertStringContainsString("## Products\n\n- [Shared Hosting](https://www.example.com/store/shared): Hosting for & small sites. From R85.00 a month.\n- [Cloud](https://www.example.com/store/cloud): From R1200.00 a year.\n\n## Optional", $result->content);
        self::assertStringContainsString('The knowledgebase has its own index', $result->content);
        self::assertContains('Line 15: https://www.example.com/store/shared is already linked on line 9.', $result->warnings);
    }

    public function testCatalogueOnlyKeepsGivenOrderAndMayNameHiddenGroups(): void
    {
        $result = $this->render(['template' => "# X\n\n{{catalogue only=old,cloud}}\n"]);
        self::assertSame([], $result->errors);
        self::assertMatchesRegularExpression('/## Old Stuff.*## Cloud/s', $result->content);
        self::assertStringContainsString('[Old Stuff](https://www.example.com/store/old): From R1 a month.', $result->content);
    }

    public function testReferenceErrors(): void
    {
        $template = "# X\n\n{{price product=999}} {{url group=nope}} {{price}} {{bogus}} {{price product=21 }}\nText {{sitemap}} here\n{{catalogue only=nope}}\n";
        $repo = Fixtures::repository();
        $repo->pricing[1][21] = Fixtures::cycles('-1.00');
        $errors = $this->render(['template' => $template], $repo)->errors;
        self::assertContains('Line 3: {{price product=999}} names a product that does not exist.', $errors);
        self::assertContains('Line 3: {{url group=nope}} names a product group that does not exist.', $errors);
        self::assertContains('Line 3: {{price}} needs product=ID or group=SLUG.', $errors);
        self::assertContains('Line 3: unknown token {{bogus}}.', $errors);
        self::assertContains('Line 3: {{price product=21 }} has no price in the default currency.', $errors);
        self::assertContains('Line 4: {{sitemap}} must be on a line of its own.', $errors);
        self::assertContains('Line 5: no product group "nope".', $errors);
    }

    public function testTemplateWithoutH1IsAnError(): void
    {
        $result = $this->render(['template' => "Hello\n"]);
        self::assertFalse($result->ok());
    }

    public function testSitemapSkipsLinkedExcludedAndUsesOverridesAndTitles(): void
    {
        file_put_contents($this->dir . '/sitemap.xml', Fixtures::sitemap(
            'https://www.example.com/about',
            'https://www.example.com/help',
            'https://www.example.com/legal/terms',
            'https://www.example.com/store/cloud',
            'https://www.example.com/scope',
        ));
        $fetcher = new FakeFetcher([
            'https://www.example.com/about' => '<title>About us - Example Host</title><meta name="description" content="Who we are.">',
            'https://www.example.com/help' => '<title>Ignored</title>',
        ]);
        $repo = Fixtures::repository();
        $result = $this->render([
            'template' => "# {{site.name}}\n\n> S\n\n## Cloud\n\n- [Cloud]({{url group=cloud}})\n\n## Pages\n\n{{sitemap limit=3}}\n",
            'page_overrides' => "/help | Help | Email or ticket\n!/legal/*",
            'fetch_titles' => 'on',
        ], $repo, $fetcher);
        self::assertSame([], $result->errors);
        self::assertStringContainsString("## Pages\n\n- [About us](https://www.example.com/about): Who we are.\n- [Help](https://www.example.com/help): Email or ticket\n- [Scope](https://www.example.com/scope)\n", $result->content);
        self::assertNotContains('https://www.example.com/legal/terms', $fetcher->requests);
        self::assertNotNull($repo->state('title_cache'));
    }

    public function testBasicUrlModeAndNoSystemUrl(): void
    {
        $repo = Fixtures::repository();
        $repo->site['routeMode'] = 'basic';
        self::assertStringContainsString('(https://www.example.com/index.php?rp=/store/cloud/cloud-1)', $this->render(['sitemap' => ''], $repo)->content);
        $repo->site['systemUrl'] = '';
        self::assertStringContainsString('System URL', $this->render([], $repo)->errors[0]);
    }

    public function testNoCurrencyStillRendersWithoutPrices(): void
    {
        $repo = Fixtures::repository();
        $repo->currency = null;
        $result = $this->render(['sitemap' => ''], $repo);
        self::assertSame([], $result->errors);
        self::assertContains('WHMCS has no currency, so no price can be shown.', $result->warnings);
        self::assertStringContainsString('- [Starter](https://www.example.com/store/shared/starter): One website, 20 GB of storage.', $result->content);
    }

    public function testFreeProductsDoNotMakeAPaidGroupFromFree(): void
    {
        $repo = Fixtures::repository();
        $repo->products[] = \LlmsTxt\ArrayRepository::product(14, 1, 'Quote only', 'quote', 'shared', '', 'free');
        $result = $this->render(['sitemap' => '', 'free_text' => 'quoted', 'template' => "# X\n\n{{catalogue only=shared,domains}}\n"], $repo);
        self::assertStringContainsString('[Shared Hosting](https://www.example.com/store/shared): Hosting for & small sites. From R85 a month.', $result->content);
        self::assertStringContainsString('[Quote only](https://www.example.com/store/shared/quote): Quoted.', $result->content);
        self::assertStringContainsString('[Domains](https://www.example.com/store/domains): Register and transfer. Quoted.', $result->content);
    }

    public function testTidy(): void
    {
        self::assertSame("# A\n\n## B\n\ntext\n", Generator::tidy("# A\n>\n\n\n\n## Empty\n\n## B\n\ntext\n\n## End\n\n"));
    }
}
