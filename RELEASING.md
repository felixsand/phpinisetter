# Release checklist: v2.0.0

## Status of this candidate

The supplied repository is based on `v1.2.0` (`cd05408`). This candidate upgrades the dependency constraints, removes the stale lockfile, updates the application and adds tests and CI. The stale lockfile cannot be safely edited by hand. **Do not tag or publish until a fresh `composer.lock` has been generated and audited and all CI jobs pass.**

The preparation environment had PHP 8.4.24 but did not have Composer, PHPUnit, required test extensions or network connectivity to Packagist. The dependency-free smoke suite passed locally (30 checks), and PHP syntax checks passed. The full Symfony/PHPUnit suite, Composer audit and PHP-version matrix were not executed here. The underlying application is intended for trusted paths and settings; the in-place write is not crash-atomic.

## Prepare a branch

From the original clean checkout, apply the supplied Git patch (or copy the updated source files into the working tree, including deletions and hidden files):

```bash
git switch -c release/2.0.0
git apply --index /path/to/phpinisetter-v2.0.0.patch
```

## Resolve dependencies and verify

Use current Composer 2 and a security-patched PHP 8.3+ with DOM, mbstring, XML and XMLWriter enabled. `config.platform.php` targets the minimum supported PHP 8.3.0 for dependency resolution; it is not a recommendation to run that old patch version.

```bash
composer update --no-interaction --prefer-dist --no-plugins --no-scripts
composer validate --strict
composer audit --locked
composer check-platform-reqs
composer test
composer test:smoke
php phpinisetter phpIni:set --help
```

Stop if any command fails. Do not bypass security advisories or platform requirements. Review the dependency changes, confirm PHPUnit resolves to at least 12.5.47, verify no abandoned dependencies or advisory findings, and commit the regenerated lockfile. Ensure GitHub Actions passes on the full PHP matrix and on the dependency-range jobs. Consider testing against actual PHP configuration files on each intended OS before release.

## Commit and publish

Once checks pass, replace `(unreleased)` in CHANGELOG.md with the release date and commit:

```bash
git add -A
git commit -m "Release 2.0.0: modernize dependencies and harden INI editing"
git push -u origin release/2.0.0
```

Open and merge a pull request after review and green CI. Then tag the merged commit (the supplied repository uses `master`):

```bash
git switch master
git pull --ff-only
git tag -a v2.0.0 -m "PhpIniSetter 2.0.0"
git push origin v2.0.0
```

Create a GitHub Release from the tag using the v2.0.0 changelog. Confirm Packagist receives the tag (trigger its update manually if auto-update is not configured) and Dependabot closes the reported alert after the fixed lockfile reaches the default branch. Confirm a fresh consumer installation with `composer require felixsand/phpinisetter:^2.0` and `composer audit` in a temporary project.
