<?php
declare(strict_types=1);

final class Validator
{
    public static function cleanString(mixed $val, int $maxLength = 500): string
    {
        $str = trim((string)$val);
        $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str) ?? '';
        if (mb_strlen($str) > $maxLength) {
            $str = mb_substr($str, 0, $maxLength);
        }
        return $str;
    }

    public static function isValidEmail(string $email): bool
    {
        return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    public static function isValidNigerianPhone(string $phone): bool
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        return strlen($digits) >= 10 && strlen($digits) <= 14;
    }

    public static function isValidNin(string $nin): bool
    {
        $digits = preg_replace('/\D+/', '', $nin) ?? '';
        return strlen($digits) === 11;
    }

    public static function normalizeNin(string $nin): string
    {
        return preg_replace('/\D+/', '', $nin) ?? '';
    }

    public static function positiveInt(mixed $val, int $min = 0, int $max = 1000000000): int
    {
        $num = (int)$val;
        if ($num < $min) {
            return $min;
        }
        if ($num > $max) {
            return $max;
        }
        return $num;
    }
}
