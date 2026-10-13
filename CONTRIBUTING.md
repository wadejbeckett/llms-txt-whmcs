# Contributing

llms.txt for WHMCS is developed in the open. Bug reports and pull requests are welcome through GitHub issues and pull requests. Security problems go through a private security advisory instead; see [SECURITY.md](SECURITY.md).

## Toolchain

Runtime: PHP 8.1 or newer. The development tooling (PHPUnit, PHPStan, illuminate/database for the integration test) is locked against a PHP 8.1 platform (`config.platform.php` in `composer.json`), so one lock file installs on every supported PHP version. PHPStan analyses the module against PHP 8.1, so code under `modules/` must not use anything newer.

## Before sending a change

```bash
composer install
vendor/bin/phpunit --testsuite unit
vendor/bin/phpstan analyse --no-progress
```

Both must pass; CI runs them on PHP 8.1, 8.2 and 8.3. After touching `CapsuleRepository`, `Sql` or `Schema`, also run the integration suite against a WHMCS database copy (see the README).

## Conventions

- Every source file starts with `// SPDX-License-Identifier: AGPL-3.0-or-later`.
- Documentation and user-facing text are written in the organisation's voice, never in the first person singular.
- Nothing under `modules/` carries an environment-specific value (host names, currency codes, product ids); `tests/NeutralityTest.php` enforces part of this.
- Money is handled as decimal strings with `bcmath`, never as floats.
- The module reads only data an anonymous visitor can already see.
