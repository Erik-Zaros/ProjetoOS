<?php

declare(strict_types=1);

namespace App\Sanitizer;

class Sanitizer
{
    public static function string(mixed $val, bool $stripTags = true): string
    {
        if ($val === null || is_array($val) || is_object($val)) {
            return '';
        }

        $str = (string) $val;
        $str = str_replace("\0", '', $str);
        $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str) ?? $str;

        if ($stripTags) {
            $str = strip_tags($str);
        }

        return trim($str);
    }

    public static function int(mixed $val, int $default = 0): int
    {
        if (is_int($val)) {
            return $val;
        }

        if (is_numeric($val)) {
            return (int) $val;
        }

        return $default;
    }

    public static function nullableInt(mixed $val, bool $positiveOnly = true): ?int
    {
        if ($val === null || $val === '' || is_array($val) || is_object($val)) {
            return null;
        }

        if (!is_numeric($val)) {
            return null;
        }

        $int = (int) $val;
        if ($positiveOnly && $int <= 0) {
            return null;
        }

        return $int;
    }

    public static function onlyDigits(mixed $val): string
    {
        if ($val === null || is_array($val) || is_object($val)) {
            return '';
        }

        return preg_replace('/\D+/', '', (string) $val) ?? '';
    }

    public static function bool(mixed $val): bool
    {
        return in_array($val, ['t', 'on', 'true', '1', 1, true], true);
    }

    public static function date(mixed $val): ?string
    {
        $str = self::string($val);
        if ($str === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y'] as $formato) {
            $dt = \DateTime::createFromFormat($formato, $str);
            if ($dt && $dt->format($formato) === $str) {
                return $dt->format('Y-m-d');
            }
        }

        return null;
    }

    public static function uuid(mixed $val): ?string
    {
        $str = strtolower(self::string($val));
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $str)) {
            return $str;
        }

        return null;
    }

    public static function identifier(mixed $val): string
    {
        if ($val === null || is_array($val) || is_object($val)) {
            return '';
        }

        return preg_replace('/[^a-zA-Z0-9_]/', '', (string) $val) ?? '';
    }

    public static function array(array $input, array $rawKeys = ['senha', 'pecas', 'hashes']): array
    {
        $clean = [];

        foreach ($input as $key => $value) {
            $cleanKey = is_string($key) ? self::string($key) : $key;

            if (is_string($cleanKey) && in_array($cleanKey, $rawKeys, true)) {
                $clean[$cleanKey] = is_string($value) ? str_replace("\0", '', $value) : $value;
                continue;
            }

            if (is_array($value)) {
                $clean[$cleanKey] = self::array($value, $rawKeys);
            } else {
                $clean[$cleanKey] = self::string($value);
            }
        }

        return $clean;
    }
}
