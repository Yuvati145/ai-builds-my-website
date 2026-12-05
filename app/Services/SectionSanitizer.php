<?php

namespace App\Services;

/**
 * Forces any array (AI output or user input) into the exact shape declared in config/sections.php:
 * strips HTML, limits lengths/list sizes, drops empty list rows, allows only http(s) URLs.
 */
class SectionSanitizer
{
    public static function clean(array $fields, mixed $data): array
    {
        $data = is_array($data) ? $data : [];
        $out = [];
        foreach ($fields as $name => $def) {
            $value = $data[$name] ?? null;
            $out[$name] = match ($def['type']) {
                'list'     => self::list($def, $value),
                'textarea' => self::str($value, 1500),
                'url'      => self::url($value),
                default    => self::str($value, 200),
            };
        }
        return $out;
    }

    private static function list(array $def, mixed $value): array
    {
        $items = is_array($value) ? array_values($value) : [];
        $out = [];
        foreach (array_slice($items, 0, $def['max'] ?? 10) as $item) {
            if ($def['of'] === 'string') {
                $s = self::str($item, 300);
                if ($s !== '') {
                    $out[] = $s;
                }
            } else {
                $row = self::clean($def['of'], $item);
                if (array_filter($row, fn ($v) => $v !== '')) {
                    $out[] = $row;
                }
            }
        }
        return $out;
    }

    private static function str(mixed $v, int $max): string
    {
        if (!is_scalar($v)) {
            return '';
        }
        return mb_substr(trim(strip_tags((string) $v)), 0, $max);
    }

    private static function url(mixed $v): string
    {
        $s = self::str($v, 500);
        return preg_match('#^https?://[^\s]+$#i', $s) ? $s : '';
    }
}
