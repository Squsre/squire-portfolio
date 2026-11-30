<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Session based flash messages.
 */
final class Flash
{
    private const KEY = '_flash';

    public static function add(string $type, string $message): void
    {
        Security::startSession();

        $_SESSION[self::KEY] ??= [];
        $_SESSION[self::KEY][] = ['type' => $type, 'message' => $message];
    }

    public static function success(string $message): void
    {
        self::add('success', $message);
    }

    public static function error(string $message): void
    {
        self::add('error', $message);
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public static function pull(): array
    {
        Security::startSession();

        $messages = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);

        return is_array($messages) ? array_values($messages) : [];
    }
}