<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Reads the permission list from config/access.php.
 * Permission names have the form "{resource}.{ability}".
 */
final class PermissionRegistry
{
    public static function name(string $resource, string $ability): string
    {
        return "{$resource}.{$ability}";
    }

    /**
     * @return array<string, list<string>> resource => permission names
     */
    public static function grouped(): array
    {
        /** @var array<string, list<string>> $config */
        $config = config('access.permissions', []);

        $grouped = [];

        foreach ($config as $resource => $abilities) {
            $grouped[$resource] = array_map(
                static fn (string $ability): string => self::name($resource, $ability),
                $abilities,
            );
        }

        return $grouped;
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_merge(...array_values(self::grouped()));
    }
}
