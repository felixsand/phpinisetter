# PhpIniSetter

[![Latest Stable Version](https://img.shields.io/packagist/v/felixsand/phpinisetter)](https://packagist.org/packages/felixsand/phpinisetter)
[![CI](https://github.com/felixsand/phpinisetter/actions/workflows/ci.yml/badge.svg)](https://github.com/felixsand/phpinisetter/actions/workflows/ci.yml)
[![License](https://img.shields.io/packagist/l/felixsand/phpinisetter)](LICENSE)

A console command for updating existing `php.ini` files in development, testing and controlled administration environments.

## Requirements

- PHP 8.3 or later within PHP 8.x, on a current security-patched release.
- Composer 2 and Symfony Console 7.4 LTS (7.4.24 or later).

Version 2 introduces breaking dependency and exit-code changes; see [CHANGELOG.md](CHANGELOG.md).

## Installation

```bash
composer require felixsand/phpinisetter:^2.0
```

## Usage

Update the main configuration file loaded by the current CLI PHP process:

```bash
vendor/bin/phpinisetter phpIni:set memory_limit 256M
```

Or target an existing local file explicitly:

```bash
vendor/bin/phpinisetter phpIni:set memory_limit 256M --file=/path/to/php.ini
```

Values are INI syntax, not shell expressions. Quote arguments as appropriate for your shell. For example:

```bash
vendor/bin/phpinisetter phpIni:set include_path '".:/opt/php"' --file=/path/to/php.ini
```

The command returns `0` on success, `1` for file or I/O errors, and `2` for invalid input. If no main `php.ini` is loaded, use `--file`. This tool does not update additional scanned `.ini` files automatically or reload PHP-FPM. Use `php --ini` to inspect the CLI configuration.

### Embed in a Symfony Console application

```php
#!/usr/bin/env php
<?php
require __DIR__ . '/vendor/autoload.php';

use PhpIniSetter\PhpIniSetter;
use Symfony\Component\Console\Application;

$application = new Application();
$application->addCommand(new PhpIniSetter());
$application->run();
```

### Editing behavior and security boundary

- Matches active directive names case-insensitively, including tabs around `=`. Existing active duplicates before any `[PATH=...]` or `[HOST=...]` section are all replaced. Missing directives are inserted before the first such scoped section, or at the end of the file. The scoped portion is not modified.
- Preserves unrelated lines, existing line endings and file metadata by editing the existing inode. An exclusive advisory file lock is required. Existing multiline quoted or malformed quoted assignments that cannot be handled safely are refused.
- Accepts local, existing, readable and writable regular files only. Trusted symbolic links are resolved to their targets. Directive names must use letters, digits, underscores, dots or hyphens; values must be valid single-line INI syntax without disallowed control characters.
- The caller must trust the file, its parent directories, its symlink targets and the directive/value. This is not a sandbox or authorization layer; valid PHP settings can load executable code or weaken security. Do not expose the command to untrusted input or run Composer-installed scripts as root unnecessarily.
- Back up important configuration files first. Writes are in-place, not crash-atomic; restoration after write failure is best effort. Locks protect only cooperating processes, not hostile path replacement or external writers. This tool validates syntax, not whether a setting is valid for a particular PHP extension or SAPI.

## Development

```bash
composer install
composer audit --locked
composer test
composer test:smoke
```

The dependency-free regression suite can also be run with `php tests/smoke.php`. GitHub Actions checks the locked dependency graph and tests the PHP 8.3–8.6 matrix; a separate job resolves the lowest and current allowed dependencies on PHP 8.3. See [RELEASING.md](RELEASING.md) for the release checklist.

## Author and license

Felix Sandström ([GitHub](https://github.com/felixsand)). Licensed under the MIT License; see [LICENSE](LICENSE).
