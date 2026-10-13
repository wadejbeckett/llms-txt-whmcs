<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests\Integration;

use Illuminate\Database\Capsule\Manager;
use LlmsTxt\CapsuleRepository;
use LlmsTxt\Generator;
use LlmsTxt\Schema;
use LlmsTxt\Settings;
use LlmsTxt\Tests\Support\FakeFetcher;
use PHPUnit\Framework\TestCase;

/**
 * Runs CapsuleRepository through Illuminate Capsule against a real WHMCS database (a copy, never a
 * live one): every read statement on the WHMCS tables, a full render, and, in a separate scratch
 * database, the module's own table. Read-only on the WHMCS database.
 *
 * Skipped unless LLMSTXT_DB_NAME is set. Connection: LLMSTXT_DB_SOCKET, or LLMSTXT_DB_HOST and
 * LLMSTXT_DB_PORT; LLMSTXT_DB_USER, LLMSTXT_DB_PASSWORD. LLMSTXT_SCRATCH_DB names an empty
 * database for the schema test (skipped when unset).
 */
final class CapsuleRepositoryTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!class_exists('WHMCS\Database\Capsule', false)) {
            class_alias(Manager::class, 'WHMCS\Database\Capsule');
        }
    }

    private static function connect(string $database): void
    {
        $capsule = new Manager();
        $config = [
            'driver' => 'mysql',
            'database' => $database,
            'username' => (string) (getenv('LLMSTXT_DB_USER') ?: 'root'),
            'password' => (string) (getenv('LLMSTXT_DB_PASSWORD') ?: ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ];
        $socket = getenv('LLMSTXT_DB_SOCKET');
        if (is_string($socket) && $socket !== '') {
            $config['unix_socket'] = $socket;
        } else {
            $config['host'] = (string) (getenv('LLMSTXT_DB_HOST') ?: '127.0.0.1');
            $config['port'] = (string) (getenv('LLMSTXT_DB_PORT') ?: '3306');
        }
        $capsule->addConnection($config);
        $capsule->setAsGlobal();
    }

    private static function database(string $variable): string
    {
        $name = getenv($variable);
        if (!is_string($name) || $name === '') {
            self::markTestSkipped("Set $variable to run against a WHMCS database copy.");
        }
        return $name;
    }

    public function testReadsTheWhmcsTables(): void
    {
        self::connect(self::database('LLMSTXT_DB_NAME'));
        $repo = new CapsuleRepository();
        $site = $repo->site();
        self::assertNotSame('', $site['systemUrl']);
        $currency = $repo->defaultCurrency();
        self::assertNotNull($currency);
        $groups = $repo->productGroups();
        $products = $repo->products();
        self::assertNotSame([], $groups);
        self::assertNotSame([], $products);
        foreach ($products as $product) {
            self::assertStringNotContainsString('&amp;', $product['name']);
        }
        $pricing = $repo->productPricing($currency['id']);
        self::assertNotSame([], $pricing);
        self::assertSame(['monthly', 'quarterly', 'semiannually', 'annually', 'biennially', 'triennially'], array_keys(reset($pricing)));
        self::assertLessThanOrEqual(2, count($repo->announcements(2)));
        self::assertIsArray($repo->knowledgebaseArticles(5));
        self::assertIsArray($repo->settings());
    }

    public function testRendersTheDefaultTemplateFromTheDatabase(): void
    {
        self::connect(self::database('LLMSTXT_DB_NAME'));
        $repo = new CapsuleRepository();
        $result = (new Generator($repo, Settings::fromArray(['sitemap' => '', 'summary' => 'Test.']), new FakeFetcher(), sys_get_temp_dir(), time()))->generate();
        self::assertSame([], $result->errors, implode("\n", $result->errors));
        self::assertMatchesRegularExpression('/^# \S/', $result->content);
        self::assertStringContainsString('/store/', $result->content);
    }

    public function testStateTableRoundTrip(): void
    {
        self::connect(self::database('LLMSTXT_SCRATCH_DB'));
        Schema::uninstall();
        Schema::install();
        Schema::install(); // idempotent
        $repo = new CapsuleRepository();
        self::assertNull($repo->state('stale'));
        $repo->saveState('stale', '1');
        $repo->saveState('stale', '0');
        $repo->saveState('title_cache', str_repeat('x', 70000));
        self::assertSame('0', $repo->state('stale'));
        self::assertSame(70000, strlen((string) $repo->state('title_cache')));
        Schema::uninstall();
        self::assertFalse(Manager::schema()->hasTable(Schema::STATE));
    }
}
