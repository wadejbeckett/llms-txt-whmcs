<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Admin;

use LlmsTxt\Module;
use LlmsTxt\Result;

/** The addon's admin page: status, Preview, Regenerate now, token reference. */
final class Page
{
    public function __construct(private Module $module)
    {
    }

    /**
     * @param array<string,mixed> $get
     * @param array<string,mixed> $post
     */
    public function render(string $moduleLink, array $get, array $post, string $tokenField): string
    {
        $html = '';
        if (($post['action'] ?? '') === 'regenerate') {
            $run = $this->module->regenerate('admin');
            $html .= $run['errors'] === []
                ? '<div class="alert alert-success">' . self::e(self::statusText($run['status'])) . '</div>'
                : '<div class="alert alert-danger">The file was not written. ' . self::e(implode(' ', $run['errors'])) . '</div>';
        }
        $html .= $this->status($moduleLink, $tokenField);
        if (($get['action'] ?? '') === 'preview') {
            $html .= $this->preview($this->module->preview());
        }
        return $html . self::reference();
    }

    private function status(string $moduleLink, string $tokenField): string
    {
        $path = $this->module->outputPath();
        $dir = $this->module->outputDir();
        $exists = is_file($path);
        $writable = $dir !== '' && is_dir($dir) && is_writable($dir) && (!$exists || is_writable($path));
        $run = $this->module->lastRun();
        $rows = [
            ['File', self::e($path) . ($exists ? ' (' . (int) filesize($path) . ' bytes, modified ' . self::e(date('Y-m-d H:i', (int) filemtime($path))) . ')' : ' (not there yet)')],
            ['Writable', $writable ? 'Yes' : '<span class="text-danger">No: PHP cannot write to ' . self::e($dir === '' ? '(no directory)' : $dir) . '</span>'],
            ['Stale', $this->module->isStale() ? 'Yes: the next cron run regenerates' : 'No'],
        ];
        if ($run !== null) {
            $rows[] = ['Last run', self::e(date('Y-m-d H:i', $run['at']) . ' by ' . $run['trigger'] . ': ' . self::statusText($run['status']))];
            if ($run['errors'] !== []) {
                $rows[] = ['Errors', self::list($run['errors'])];
            }
            if ($run['warnings'] !== []) {
                $rows[] = ['Warnings', self::list($run['warnings'])];
            }
        } else {
            $rows[] = ['Last run', 'Never'];
        }
        $table = '<table class="table table-condensed" style="max-width:60em">';
        foreach ($rows as [$label, $value]) {
            $table .= '<tr><th style="width:10em">' . self::e($label) . '</th><td>' . $value . '</td></tr>';
        }
        $table .= '</table>';
        $link = self::e($moduleLink);
        return '<h2>llms.txt</h2>' . $table
            . '<form method="post" action="' . $link . '" style="display:inline">' . $tokenField
            . '<input type="hidden" name="action" value="regenerate"><button type="submit" class="btn btn-primary">Regenerate now</button></form> '
            . '<a class="btn btn-default" href="' . $link . '&amp;action=preview">Preview</a> '
            . '<span class="text-muted">Settings: System Settings &gt; Addon Modules &gt; llms.txt &gt; Configure.</span>';
    }

    private function preview(Result $result): string
    {
        $html = '<h3 style="margin-top:1.5em">Preview (not written)</h3>';
        if ($result->errors !== []) {
            $html .= '<div class="alert alert-danger"><strong>Errors: this would not be written.</strong>' . self::list($result->errors) . '</div>';
        }
        if ($result->warnings !== []) {
            $html .= '<div class="alert alert-warning"><strong>Warnings</strong>' . self::list($result->warnings) . '</div>';
        }
        return $html . '<pre style="white-space:pre-wrap;max-height:40em;overflow:auto">' . self::e($result->content) . '</pre>';
    }

    private static function reference(): string
    {
        $rows = [
            '{{site.name}}, {{site.url}}, {{site.summary}}, {{date}}' => 'Company name, System URL, the Summary setting, today\'s date.',
            '{{price product=ID}} / {{price group=SLUG}}' => 'A product\'s price, or the lowest in a group, in the default currency ("$10 a month").',
            '{{url product=ID}} / {{name group=SLUG}}' => 'A product\'s or group\'s store URL or name. Groups accept a slug or an id.',
            '{{catalogue only=… exclude=…}}' => 'Alone on a line: one section per visible product group with its products and prices.',
            '{{groups only=… exclude=…}}' => 'Alone on a line: one list item per visible group with its "from" price.',
            '{{announcements limit=10}}' => 'Alone on a line: the latest published announcements.',
            '{{knowledgebase limit=100}}' => 'Alone on a line: public knowledgebase articles (nothing when there are none).',
            '{{sitemap limit=200}}' => 'Alone on a line: sitemap pages that nothing else in the file links.',
        ];
        $html = '<h3 style="margin-top:1.5em">Template tokens</h3><table class="table table-condensed" style="max-width:60em">';
        foreach ($rows as $token => $meaning) {
            $html .= '<tr><td><code>' . self::e($token) . '</code></td><td>' . self::e($meaning) . '</td></tr>';
        }
        return $html . '</table><p class="text-muted">A section left with no list items is dropped with its heading. Errors (unknown token, missing product or group, no H1) keep the last good file.</p>';
    }

    private static function statusText(string $status): string
    {
        return match ($status) {
            'written' => 'llms.txt written.',
            'unchanged' => 'llms.txt is already up to date.',
            'write_failed' => 'Writing failed.',
            default => 'Not written because of errors.',
        };
    }

    /** @param list<string> $items */
    private static function list(array $items): string
    {
        return '<ul style="margin:0">' . implode('', array_map(static fn (string $i): string => '<li>' . self::e($i) . '</li>', $items)) . '</ul>';
    }

    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
