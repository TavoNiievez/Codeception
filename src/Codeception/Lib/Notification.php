<?php

declare(strict_types=1);

namespace Codeception\Lib;

class Notification
{
    /** @var array<string, int> */
    private static array $messages = [];

    public static function warning(string $message, string $location): void
    {
        self::add('WARNING', $message, $location);
    }

    public static function deprecate(string $message, string $location = ''): void
    {
        self::add('DEPRECATION', $message, $location);
    }

    private static function add(string $type, string $message, string $location): void
    {
        $message = "$type: " . ($location === '' ? $message : "$message $location");
        self::$messages[$message] = (self::$messages[$message] ?? 0) + 1;
    }

    /**
     * @internal
     * @return array<string, int>
     */
    public static function take(): array
    {
        [$messages, self::$messages] = [self::$messages, []];
        return $messages;
    }

    /**
     * @internal
     * @param array<string, int> $messages
     */
    public static function import(array $messages): void
    {
        foreach ($messages as $message => $times) {
            self::$messages[$message] = (self::$messages[$message] ?? 0) + $times;
        }
    }

    /** @return string[] */
    public static function all(): array
    {
        $messages = array_map(static fn(string $message, int $times) => $times > 1 ? "{$times}x $message" : $message, array_keys(self::$messages), self::$messages);
        self::$messages = [];
        return $messages;
    }
}
