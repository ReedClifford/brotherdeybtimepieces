<?php

namespace App;

class OrderContact
{
    public static function normalize(?string $contact): string
    {
        return self::canonical($contact) ?? trim($contact ?? '');
    }

    public static function identity(?string $contact): ?string
    {
        $value = self::normalize($contact);
        return $value === '' || $value === '-' ? null : mb_strtolower($value);
    }
    public static function canonical(?string $contact): ?string
    {
        $contact = trim($contact ?? '');
        if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            return strtolower($contact);
        }
        $digits = preg_replace('/[\s().-]/', '', $contact);
        if (!preg_match('/^\+?[0-9]{7,15}$/', $digits)) return null;
        // Normalize common Philippine local and international formats.
        if (preg_match('/^09[0-9]{9}$/', $digits)) {
            return '+63'.substr($digits, 1);
        }
        if (preg_match('/^639[0-9]{9}$/', $digits)) {
            return '+'.$digits;
        }
        return $digits;
    }
}
