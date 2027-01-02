<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Application;
use Codeception\Lib\Notification;

/** What the attribute `PreserveGlobalState` gives to a separate process: settings of PHP, constants, files and global variables. */
final class GlobalState
{
    /** Belongs to the process itself. */
    private const array OF_PROCESS = ['PHP_SELF', 'SCRIPT_NAME', 'SCRIPT_FILENAME', 'PATH_TRANSLATED', 'DOCUMENT_ROOT', 'REQUEST_TIME', 'REQUEST_TIME_FLOAT', 'argv', 'argc'];

    private const array SUPERGLOBALS = ['_ENV', '_POST', '_GET', '_COOKIE', '_SERVER', '_FILES', '_REQUEST'];

    /** @return array<string, mixed> */
    public static function capture(string $test): array
    {
        $globals = [];
        foreach ($GLOBALS as $name => $value) {
            $isOwn = $value instanceof Application || in_array($name, [...self::SUPERGLOBALS, 'GLOBALS', '_composer_autoload_path', '_composer_bin_dir', '__composer_autoload_files'], true);
            $isOwn || $globals[] = [[$name], $value];
        }
        foreach (self::SUPERGLOBALS as $name) {
            foreach ($GLOBALS[$name] ?? [] as $key => $value) {
                ($name === '_SERVER' && in_array($key, self::OF_PROCESS, true)) || $globals[] = [[$name, $key], $value];
            }
        }
        $settings = [];
        foreach (ini_get_all() ?: [] as $name => ['global_value' => $global, 'local_value' => $local]) {
            $global === $local || $settings[$name] = (string) $local;
        }
        $constants = array_map(static fn(string $name, mixed $value) => [[$name], $value], array_keys($user = get_defined_constants(true)['user'] ?? []), $user);
        return [
            'settings' => $settings,
            'constants' => self::serialize($constants, 'Constant', $test),
            'files' => array_values(array_filter(get_included_files(), self::belongsToProject(...))),
            'globals' => self::serialize($globals, 'Global variable', $test),
        ];
    }

    /**
     * @param list<array{list<int|string>, mixed}> $values
     * @return list<array{list<int|string>, string}>
     */
    private static function serialize(array $values, string $kind, string $test): array
    {
        $serialized = [];
        foreach ($values as [$path, $value]) {
            try {
                is_resource($value) && throw new \UnexpectedValueException('it is a resource');
                $serialized[] = [$path, serialize($value)];
            } catch (\Throwable $e) {
                Notification::warning("$kind " . implode('/', $path) . " was not preserved: {$e->getMessage()} in", $test);
            }
        }
        return $serialized;
    }

    private static function belongsToProject(string $file): bool
    {
        $file = strtr($file, '\\', '/');
        $own = strtr(dirname(__DIR__, 3), '\\', '/');
        $isOwn = array_any(['src', 'ext', 'vendor', 'app.php', 'autoload.php', 'codecept'], static fn(string $name) => str_starts_with($file, "$own/$name"));
        $isStarted = in_array(realpath($file), [realpath($_SERVER['SCRIPT_FILENAME'] ?? ''), realpath((string) ini_get('auto_prepend_file'))], true);
        // a Cept is a test itself
        return !$isOwn && !$isStarted && !str_ends_with($file, 'Cept.php') && !str_contains($file, '://') && !str_contains($file, '/vendor/') && is_file($file);
    }

    /** @param array<string, mixed> $state */
    public static function restore(array $state): void
    {
        foreach ($state['settings'] as $name => $value) {
            @ini_set($name, $value);
        }
        foreach ($state['constants'] as [[$name], $value]) {
            defined($name) || define($name, unserialize($value));
        }
        ob_start();
        try {
            foreach ($state['files'] as $file) {
                (static fn() => require_once $file)();
            }
        } finally {
            ob_end_clean();
        }
        foreach ($state['globals'] as [$path, $value]) {
            count($path) === 1 ? $GLOBALS[$path[0]] = unserialize($value) : $GLOBALS[$path[0]][$path[1]] = unserialize($value);
        }
    }
}
