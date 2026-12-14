<?php

namespace Modules\Auth\Support;

class LoginNormalizer
{
    public static function normalize(string $value): string
    {
        $value = trim($value);

        return str_contains($value, '@') ? $value : (string) preg_replace('/[\s\-\.\(\)]/', '', $value);
    }
}
