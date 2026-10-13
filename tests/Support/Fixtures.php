<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests\Support;

use LlmsTxt\ArrayRepository;

/** A small fictional hosting catalogue on www.example.com. */
final class Fixtures
{
    public static function repository(): ArrayRepository
    {
        $r = new ArrayRepository();
        $r->site = ['companyName' => 'Example Host', 'systemUrl' => 'https://www.example.com/', 'routeMode' => 'rewrite'];
        $r->currency = ['id' => 1, 'code' => 'ZAR', 'prefix' => 'R', 'suffix' => '', 'format' => 1];
        $r->groups = [
            ArrayRepository::group(1, 'Shared Hosting', 'shared', 'Hosting for &amp; small sites', false, 2),
            ArrayRepository::group(2, 'Cloud', 'cloud', '', false, 3),
            ArrayRepository::group(3, 'Domains', 'domains', 'Register and transfer', false, 1),
            ArrayRepository::group(4, 'Old Stuff', 'old', '', true, 4),
        ];
        $r->products = [
            ArrayRepository::product(10, 1, 'Starter', 'starter', 'shared', 'One website, 20 GB of storage.'),
            ArrayRepository::product(11, 1, 'Business', 'business', 'shared', '<p>Five websites &amp; 100 GB.</p>'),
            ArrayRepository::product(12, 1, 'Retired plan', 'retired', 'shared', '', 'recurring', false, true),
            ArrayRepository::product(13, 1, 'Hidden plan', 'hidden', 'shared', '', 'recurring', true),
            ArrayRepository::product(20, 2, 'Cloud 1', 'cloud-1', 'cloud', 'One core, 1 GB.'),
            ArrayRepository::product(21, 2, 'Cloud Annual', 'cloud-annual', 'cloud', ''),
            ArrayRepository::product(30, 3, 'DNS Only', 'dns-only', 'domains', '', 'free'),
            ArrayRepository::product(40, 4, 'Legacy thing', 'legacy', 'old', ''),
        ];
        $r->pricing = [1 => [
            10 => self::cycles('85.00', '-1.00', '-1.00', '935.00'),
            11 => self::cycles('255.00'),
            12 => self::cycles('10.00'),
            13 => self::cycles('5.00'),
            20 => self::cycles('154.39'),
            21 => self::cycles('-1.00', '-1.00', '-1.00', '1200.00'),
            40 => self::cycles('1.00'),
        ]];
        $r->announcements = [
            ['id' => 9, 'date' => '2025-09-02 22:28:00', 'title' => 'Planned change: Secure mail login'],
            ['id' => 7, 'date' => '2025-03-14 10:00:00', 'title' => 'Mail delivery delay.'],
        ];
        return $r;
    }

    /** @return array<string,string> */
    public static function cycles(string $monthly, string $quarterly = '-1.00', string $semi = '-1.00', string $annual = '-1.00'): array
    {
        return ['monthly' => $monthly, 'quarterly' => $quarterly, 'semiannually' => $semi, 'annually' => $annual, 'biennially' => '-1.00', 'triennially' => '-1.00'];
    }

    public static function sitemap(string ...$urls): string
    {
        $body = '';
        foreach ($urls as $url) {
            $body .= '<url><loc>' . htmlspecialchars($url, ENT_XML1) . '</loc><priority>1.0</priority></url>';
        }
        return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . $body . '</urlset>';
    }

    public static function tempDir(): string
    {
        $dir = sys_get_temp_dir() . '/llmstxt-test-' . bin2hex(random_bytes(6));
        mkdir($dir);
        return $dir;
    }

    public static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $f) {
            if ($f !== '.' && $f !== '..') {
                $p = $dir . '/' . $f;
                is_dir($p) ? self::removeDir($p) : unlink($p);
            }
        }
        @chmod($dir, 0755);
        rmdir($dir);
    }
}
