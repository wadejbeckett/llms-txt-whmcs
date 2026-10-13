<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** A rendered file. Errors mean it must not be published; warnings are shown but do not block. */
final class Result
{
    /**
     * @param list<string> $errors
     * @param list<string> $warnings
     */
    public function __construct(public readonly string $content, public readonly array $errors, public readonly array $warnings)
    {
    }

    public function ok(): bool
    {
        return $this->errors === [];
    }
}
