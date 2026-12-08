<?php
/**
 * PhpIniSetter. Copyright (c) 2016 Felix Sandström. MIT license.
 */

declare(strict_types=1);

namespace PhpIniSetter;

use InvalidArgumentException;
use RuntimeException;

/** Edits existing local INI files. Paths and directive values must be trusted. */
final class IniFileEditor
{
    public function update(string $path, string $key, string $value): void
    {
        $this->validateDirective($key, $value);
        if ($path === '' || str_contains($path, "\0") || preg_match('~^[a-z][a-z0-9+.-]*://~i', $path)) {
            throw new InvalidArgumentException('A local php.ini file path is required.');
        }

        clearstatcache(true);
        $resolved = realpath($path);
        if ($resolved === false || !is_file($resolved) || !is_readable($resolved) || !is_writable($resolved)) {
            throw new RuntimeException('The specified php.ini file must be a readable, writable regular file.');
        }
        $expected = @stat($resolved);
        $handle = @fopen($resolved, 'r+b');
        if ($handle === false) {
            throw new RuntimeException('Could not open the php.ini file.');
        }

        try {
            $actual = fstat($handle);
            if ($expected === false || $actual === false || ($actual['mode'] & 0170000) !== 0100000
                || $expected['dev'] !== $actual['dev'] || $expected['ino'] !== $actual['ino']) {
                throw new RuntimeException('The php.ini file changed while opening it.');
            }
            if (!@flock($handle, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('Could not acquire an exclusive lock on the php.ini file.');
            }
            $original = @stream_get_contents($handle);
            if ($original === false) {
                throw new RuntimeException('Could not read the php.ini file.');
            }
            $updated = $this->replaceDirective($original, $key, $value);
            if ($updated === $original) {
                return;
            }

            // Update the existing inode to preserve ownership, permissions and links.
            // A failed write is reported and restoration is attempted under the lock.
            if (!$this->writeContents($handle, $updated)) {
                $restored = $this->writeContents($handle, $original);
                throw new RuntimeException($restored
                    ? 'Could not write the php.ini file; original contents restored.'
                    : 'Could not write or restore the php.ini file; restore it from a backup.');
            }
        } finally {
            fclose($handle); // also releases the lock
        }
    }

    private function validateDirective(string $key, string $value): void
    {
        if (!preg_match('/\A[A-Za-z0-9_][A-Za-z0-9_.-]*\z/', $key)) {
            throw new InvalidArgumentException('Invalid php.ini directive name.');
        }
        if (preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $value)) {
            throw new InvalidArgumentException('The directive value must be a single line without control characters.');
        }
        // Normal scanner rejects unterminated quotes and other malformed INI syntax.
        $parsed = @parse_ini_string($key . ' = ' . $value . "\n", false, INI_SCANNER_NORMAL);
        if ($parsed === false || count($parsed) !== 1 || !array_key_exists($key, $parsed)) {
            throw new InvalidArgumentException('Invalid php.ini directive value or syntax.');
        }
    }

    private function replaceDirective(string $contents, string $key, string $value): string
    {
        $bom = str_starts_with($contents, "\xEF\xBB\xBF") ? "\xEF\xBB\xBF" : '';
        $contents = substr($contents, strlen($bom));
        $eol = preg_match('/\r\n|\n|\r/', $contents, $match) ? $match[0] : "\n";
        $lines = preg_split('/(?<=\n)|(?<=\r)(?!\n)/', $contents, -1, PREG_SPLIT_NO_EMPTY);
        $pattern = '/\A[ \t]*' . preg_quote($key, '/') . '[ \t]*=/i';
        $replacement = $key . ' = ' . $value;
        $found = false;
        $scopeStart = count($lines);

        foreach ($lines as $index => $line) {
            $body = rtrim($line, "\r\n");
            $trimmed = ltrim($body, " \t");
            if ($trimmed === '' || str_starts_with($trimmed, ';') || str_starts_with($trimmed, '#')) {
                continue;
            }
            // Do not mistake a line inside a multiline quoted value for a directive.
            // Such files are deliberately refused rather than rewritten ambiguously.
            if (str_contains($body, '=') && (str_contains($body, '"') || str_contains($body, "'"))
                && !str_starts_with($trimmed, '[')
                && @parse_ini_string($body . "\n", false, INI_SCANNER_NORMAL) === false) {
                throw new RuntimeException('The php.ini file contains unsupported multiline or malformed directive syntax.');
            }
            // PATH/HOST sections have different PHP semantics. Only edit global directives.
            if (preg_match('/\A\[\s*(?:PATH|HOST)\s*=/i', $trimmed)) {
                $scopeStart = min($scopeStart, $index);
            }
            if ($index < $scopeStart && preg_match($pattern, $body)) {
                $lines[$index] = $replacement . substr($line, strlen($body));
                $found = true;
            }
        }
        if (!$found) {
            if ($scopeStart > 0 && !preg_match('/[\r\n]\z/', $lines[$scopeStart - 1])) {
                $lines[$scopeStart - 1] .= $eol;
            }
            array_splice($lines, $scopeStart, 0, [$replacement . $eol]);
        }
        return $bom . implode('', $lines);
    }

    /** @param resource $handle */
    private function writeContents($handle, string $contents): bool
    {
        if (!@rewind($handle)) {
            return false;
        }
        $length = strlen($contents);
        for ($offset = 0; $offset < $length; $offset += $written) {
            $written = @fwrite($handle, substr($contents, $offset, 65536));
            if ($written === false || $written === 0) {
                return false;
            }
        }
        return @ftruncate($handle, $length) && @fflush($handle) && @fsync($handle);
    }
}
