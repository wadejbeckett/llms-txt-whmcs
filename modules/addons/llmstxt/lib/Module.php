<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** Wires settings, data and output together: preview, regenerate, stale marking, removal. */
final class Module
{
    public const NAME = 'llmstxt';
    public const VERSION = '0.1.0';
    public const FILENAME = 'llms.txt';

    /** @var \Closure(string): void */
    private \Closure $log;
    /** @var \Closure(): int */
    private \Closure $clock;

    /**
     * @param (\Closure(string): void)|null $log activity log
     * @param (\Closure(): int)|null $clock unix time
     */
    public function __construct(
        private Repository $repository,
        private Fetcher $fetcher,
        private string $rootDir,
        ?\Closure $log = null,
        ?\Closure $clock = null,
    ) {
        $this->log = $log ?? static function (string $message): void {
        };
        $this->clock = $clock ?? static fn (): int => time();
    }

    /** Inside WHMCS: the database, real HTTP, the WHMCS root and the activity log. */
    public static function boot(): self
    {
        $root = defined('ROOTDIR') ? (string) constant('ROOTDIR') : '';
        return new self(
            new CapsuleRepository(),
            new StreamFetcher(),
            $root,
            static function (string $message): void {
                if (function_exists('logActivity')) {
                    logActivity('llms.txt: ' . $message);
                }
            },
        );
    }

    public function settings(): Settings
    {
        return Settings::fromArray($this->repository->settings());
    }

    public function outputDir(): string
    {
        $dir = $this->settings()->outputDir;
        return rtrim($dir !== '' ? $dir : $this->rootDir, '/');
    }

    public function outputPath(): string
    {
        return $this->outputDir() . '/' . self::FILENAME;
    }

    public function preview(): Result
    {
        return (new Generator($this->repository, $this->settings(), $this->fetcher, $this->outputDir(), ($this->clock)()))->generate();
    }

    /**
     * Render and, when there are no errors, write the file. Errors leave the existing file alone.
     *
     * @return array{at:int, trigger:string, status:string, path:string, errors:list<string>, warnings:list<string>}
     */
    public function regenerate(string $trigger): array
    {
        $result = $this->preview();
        $run = [
            'at' => ($this->clock)(),
            'trigger' => $trigger,
            'status' => 'error',
            'path' => $this->outputPath(),
            'errors' => $result->errors,
            'warnings' => $result->warnings,
        ];
        if ($this->outputDir() === '') {
            $run['errors'][] = 'No output directory: set one in the module settings.';
        }
        if ($run['errors'] === []) {
            try {
                $run['status'] = FileWriter::write($run['path'], $result->content);
                $this->repository->saveState('last_hash', hash('sha256', $result->content));
            } catch (\RuntimeException $e) {
                $run['status'] = 'write_failed';
                $run['errors'][] = $e->getMessage();
            }
        }
        $this->repository->saveState('stale', '0');
        $this->repository->saveState('last_run', (string) json_encode($run, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        if ($run['status'] === 'written') {
            ($this->log)("written to {$run['path']} ($trigger)");
        } elseif ($run['errors'] !== []) {
            ($this->log)("not written ($trigger): " . implode(' ', $run['errors']));
        }
        return $run;
    }

    /** Called by catalogue and announcement hooks: the next cron run regenerates. */
    public function markStale(): void
    {
        if ($this->settings()->regenerateOnChange) {
            $this->repository->saveState('stale', '1');
        }
    }

    public function isStale(): bool
    {
        return $this->repository->state('stale') === '1';
    }

    /** @return array{at:int, trigger:string, status:string, path:string, errors:list<string>, warnings:list<string>}|null */
    public function lastRun(): ?array
    {
        $raw = $this->repository->state('last_run');
        $run = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($run) || !isset($run['at'], $run['trigger'], $run['status'], $run['path'])) {
            return null;
        }
        $list = static fn (mixed $v): array => is_array($v) ? array_values(array_map('strval', $v)) : [];
        return [
            'at' => (int) $run['at'],
            'trigger' => (string) $run['trigger'],
            'status' => (string) $run['status'],
            'path' => (string) $run['path'],
            'errors' => $list($run['errors'] ?? []),
            'warnings' => $list($run['warnings'] ?? []),
        ];
    }

    /**
     * On deactivation: remove the file only when it is still exactly what the module last wrote,
     * so a hand-edited or replaced file is never deleted.
     *
     * @return 'removed'|'kept'|'absent'
     */
    public function removeFile(): string
    {
        $path = $this->outputPath();
        if (!is_file($path)) {
            return 'absent';
        }
        $hash = $this->repository->state('last_hash');
        $current = @file_get_contents($path);
        if ($hash === null || !is_string($current) || !hash_equals($hash, hash('sha256', $current))) {
            return 'kept';
        }
        return @unlink($path) ? 'removed' : 'kept';
    }
}
