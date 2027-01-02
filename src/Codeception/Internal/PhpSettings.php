<?php

declare(strict_types=1);

namespace Codeception\Internal;

/** Options that start another PHP with the same settings as this one, no matter how they were given. */
final class PhpSettings
{
    /** @var list<string>|null */
    private static ?array $options = null;

    /** @return list<string> */
    public static function options(): array
    {
        return self::$options ??= self::find();
    }

    /** @return list<string> */
    private static function find(): array
    {
        $file = php_ini_loaded_file();
        $options = match (true) {
            $file !== false => ['-c', $file],
            php_ini_scanned_files() === false => ['-n'],
            default => [],
        };
        $code = 'echo serialize([array_map(static fn($setting) => $setting["global_value"], ini_get_all()), get_loaded_extensions(), get_loaded_extensions(true)]);';
        $process = proc_open([PHP_BINARY, ...$options, '-r', $code], [1 => ['pipe', 'w'], 2 => ['null']], $pipes);
        $output = $process ? (string) stream_get_contents($pipes[1]) : '';
        $process && proc_close($process);
        $start = strpos($output, 'a:3:'); // behind warnings
        $known = $start === false ? null : @unserialize(substr($output, $start), ['allowed_classes' => false]);
        if (!is_array($known)) {
            return $options;
        }
        [$settings, $extensions, $zendExtensions] = $known;
        foreach (array_diff(get_loaded_extensions(), $extensions) as $name) {
            $options = [...$options, '-d', 'extension=' . strtolower($name)];
        }
        foreach (array_diff(get_loaded_extensions(true), $zendExtensions) as $name) {
            $options = [...$options, '-d', 'zend_extension=' . ($name === 'Zend OPcache' ? 'opcache' : strtolower($name))];
        }
        foreach (ini_get_all() ?: [] as $name => ['global_value' => $value]) {
            if ($value !== ($settings[$name] ?? null)) {
                $options = [...$options, '-d', $name . '=' . (preg_match('~^-?[\w.]*$~', (string) $value) ? $value : '"' . addcslashes((string) $value, '"\\') . '"')];
            }
        }
        return $options;
    }
}
