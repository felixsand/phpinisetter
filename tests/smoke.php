<?php
/** Dependency-free regression suite: php tests/smoke.php */
declare(strict_types=1);

use PhpIniSetter\IniFileEditor;

require dirname(__DIR__) . '/src/PhpIniSetter/IniFileEditor.php';

$editor = new IniFileEditor();
$path = tempnam(sys_get_temp_dir(), 'ini-setter-');
if ($path === false) {
    throw new RuntimeException('Could not create fixture.');
}
$passed = 0;
$check = static function (string $name, bool $condition) use (&$passed): void {
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $name);
    }
    ++$passed;
    echo "PASS: $name\n";
};
$edit = static function (string $name, string $before, string $key, string $value, string $after) use ($editor, $path, $check): void {
    file_put_contents($path, $before);
    $editor->update($path, $key, $value);
    $check($name, file_get_contents($path) === $after);
};
$reject = static function (string $name, string $key, string $value, string $target, string $type) use ($editor, $path, $check): void {
    $before = file_get_contents($path);
    $caught = false;
    try {
        $editor->update($target, $key, $value);
    } catch (Throwable $e) {
        $caught = $e instanceof $type;
    }
    $check($name, $caught && file_get_contents($path) === $before);
};

try {
    $edit('replace existing directive', "[PHP]\nmemory_limit = 64M\n", 'memory_limit', '128M', "[PHP]\nmemory_limit = 128M\n");
    $edit('comments preserved', "; memory_limit = 64M\n", 'memory_limit', '128M', "; memory_limit = 64M\nmemory_limit = 128M\n");
    $edit('case-insensitive duplicates and tabs', "MEMORY_LIMIT\t=64M\n memory_limit =32M\n", 'memory_limit', '128M', "memory_limit = 128M\nmemory_limit = 128M\n");
    $edit('exact directive name', "memory_limit_extra=1\n", 'memory_limit', '128M', "memory_limit_extra=1\nmemory_limit = 128M\n");
    $edit('CRLF preserved', "[PHP]\r\nmemory_limit=64M\r\n", 'memory_limit', '128M', "[PHP]\r\nmemory_limit = 128M\r\n");
    $edit('CR line endings preserved', "[PHP]\rmemory_limit=64M\r", 'memory_limit', '128M', "[PHP]\rmemory_limit = 128M\r");
    $edit('append after missing newline', 'display_errors=Off', 'memory_limit', '128M', "display_errors=Off\nmemory_limit = 128M\n");
    $edit('replace last line without newline', 'memory_limit=64M', 'memory_limit', '128M', 'memory_limit = 128M');
    $edit('empty file', '', 'memory_limit', '128M', "memory_limit = 128M\n");
    $edit('empty value', "disable_functions=exec\n", 'disable_functions', '', "disable_functions = \n");
    $edit('quoted semicolon', '', 'include_path', '"one;two"', "include_path = \"one;two\"\n");
    $edit('INI expression', '', 'error_reporting', 'E_ALL & ~E_NOTICE', "error_reporting = E_ALL & ~E_NOTICE\n");
    $edit('UTF-8 BOM preserved', "\xEF\xBB\xBFmemory_limit=64M\n", 'memory_limit', '128M', "\xEF\xBB\xBFmemory_limit = 128M\n");
    $edit('scoped directives not overwritten', "memory_limit=64M\n[PATH=/srv/app]\nmemory_limit=32M\n[HOST=example.test]\nmemory_limit=16M\n", 'memory_limit', '128M', "memory_limit = 128M\n[PATH=/srv/app]\nmemory_limit=32M\n[HOST=example.test]\nmemory_limit=16M\n");
    $edit('insert before scoped section', "[PHP]\n[HOST=example.test]\nmemory_limit=16M\n", 'memory_limit', '128M', "[PHP]\nmemory_limit = 128M\n[HOST=example.test]\nmemory_limit=16M\n");
    $reject('reject newline in value', 'memory_limit', "128M\nother=1", $path, InvalidArgumentException::class);
    $reject('reject carriage return in value', 'memory_limit', "128M\rother=1", $path, InvalidArgumentException::class);
    $reject('reject NUL in value', 'memory_limit', "128M\0", $path, InvalidArgumentException::class);
    $reject('reject malformed name', 'memory_limit = 1', '128M', $path, InvalidArgumentException::class);
    $reject('reject multiline key', "memory_limit\nother", '128M', $path, InvalidArgumentException::class);
    $reject('reject unterminated quote', 'memory_limit', '"128M', $path, InvalidArgumentException::class);
    $reject('reject stream wrapper', 'memory_limit', '128M', 'file://' . $path, InvalidArgumentException::class);
    $reject('reject missing file', 'memory_limit', '128M', $path . '.missing', RuntimeException::class);
    $reject('reject directory', 'memory_limit', '128M', dirname($path), RuntimeException::class);
    if (file_exists('/dev/null')) {
        $reject('reject device file', 'memory_limit', '128M', '/dev/null', RuntimeException::class);
    }
    file_put_contents($path, "some_setting=\"a\nmemory_limit=64M\nb\"\n");
    $reject('refuse ambiguous multiline existing value', 'memory_limit', '128M', $path, RuntimeException::class);
    file_put_contents($path, "memory_limit=64M\n");
    $lock = fopen($path, 'r+b');
    if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('Unable to lock fixture.');
    }
    try {
        $reject('reject competing writer lock', 'memory_limit', '128M', $path, RuntimeException::class);
    } finally {
        fclose($lock);
    }
    chmod($path, 0600);
    $before = stat($path);
    $editor->update($path, 'memory_limit', '128M');
    clearstatcache(true, $path);
    $after = stat($path);
    $check('inode and permissions preserved', $before['ino'] === $after['ino'] && $before['mode'] === $after['mode']);
    if (function_exists('symlink') && @symlink($path, $path . '.link')) {
        try {
            $editor->update($path . '.link', 'memory_limit', '256M');
            $check('trusted symlink preserved', is_link($path . '.link') && file_get_contents($path) === "memory_limit = 256M\n");
        } finally {
            unlink($path . '.link');
        }
    }
    if (is_string(php_ini_loaded_file())) {
        copy(php_ini_loaded_file(), $path);
        $editor->update($path, 'memory_limit', '256M');
        $parsed = parse_ini_file($path, false, INI_SCANNER_RAW);
        $check('edit a copy of the running PHP configuration', is_array($parsed) && $parsed['memory_limit'] === '256M');
    }
} finally {
    unlink($path);
}
echo "$passed checks passed.\n";
