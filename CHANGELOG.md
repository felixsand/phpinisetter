# Changelog

## 2.0.0 (unreleased)

### Security and reliability

- Require PHPUnit 12.5.47 or newer in the 12.x series. This excludes the affected PHPUnit versions in CVE-2026-24765 (GHSA-vvj3-c3rp-c85p); the fix first shipped in 12.5.8.
- Replace unsupported Symfony Console 3.x with Symfony Console 7.4 LTS, minimum 7.4.24. Refresh the entire dependency graph before release.
- Reject malformed directive keys, multiline/control-character values, invalid INI syntax, stream wrappers and non-regular file targets.
- Check open/read/lock/write/truncate/flush results. Verify the opened file identity, preserve its inode and metadata, and attempt restoration if a write fails.
- Preserve comments, CRLF/LF/CR line endings and files with no final newline; avoid overwriting scoped PATH/HOST directives. Refuse ambiguous multiline quoted assignments.
- Correct executable permissions, Composer autoload selection and propagation of CLI exit codes.
- Replace legacy CI with GitHub Actions and Dependabot. Add regression tests and dependency audit checks.

### Breaking changes

- PHP 8.3+ within PHP 8.x is required (previously PHP 7.1+).
- Symfony Console 7.4 LTS only (previously 3.x). Use `Application::addCommand()` when embedding.
- Nonzero exit codes are now `1` (I/O failure) and `2` (invalid input), rather than the previous internal `-1`.
- Former protected parsing/path helper methods were replaced by the `IniFileEditor` implementation. Subclasses overriding those methods must migrate.
- The command edits only the global region before the first PATH/HOST scope. Multiline or malformed directive syntax and non-local paths are refused.

The package name, command name `phpIni:set`, class name, positional arguments and `--file` option are unchanged.

### Advisory

https://github.com/advisories/GHSA-vvj3-c3rp-c85p

## 1.2.0

Previous published release, August 2017.
