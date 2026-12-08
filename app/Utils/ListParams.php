<?php

declare(strict_types=1);

namespace App\Utils;

final class ListParams
{
    public static function sort(array $query, array $sorts, string $default, string $defaultDir = 'asc'): array
    {
        $sort = self::text($query, 'sort');
        if (!array_key_exists($sort, $sorts)) {
            $sort = $default;
        }

        $dir = strtolower(self::text($query, 'dir'));
        if ($dir !== 'asc' && $dir !== 'desc') {
            $dir = $defaultDir;
        }

        return ['sort' => $sort, 'dir' => $dir, 'orderBy' => $sorts[$sort] . ' ' . strtoupper($dir)];
    }

    public static function page(array $query): int
    {
        $page = self::text($query, 'page');

        return ctype_digit($page) && strlen($page) <= 6 && (int) $page >= 1 ? (int) $page : 1;
    }

    public static function text(array $query, string $key, int $max = 100): string
    {
        $value = $query[$key] ?? '';
        if (!is_scalar($value)) {
            return '';
        }

        return mb_substr(trim((string) $value), 0, $max);
    }

    public static function oneOf(array $query, string $key, array $allowed): string
    {
        $value = self::text($query, $key);

        return in_array($value, $allowed, true) ? $value : '';
    }

    public static function date(array $query, string $key): string
    {
        $value = self::text($query, $key, 10);
        $date  = \DateTime::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }

    public static function id(array $query, string $key): int
    {
        $value = self::text($query, $key, 9);

        return ctype_digit($value) && (int) $value >= 1 ? (int) $value : 0;
    }

    public static function like(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }

    public static function perPage(array $query, array $allowed = [10, 20, 50, 100], int $default = 20): int
    {
        $value = self::text($query, 'per_page');

        return ctype_digit($value) && in_array((int) $value, $allowed, true) ? (int) $value : $default;
    }
}
