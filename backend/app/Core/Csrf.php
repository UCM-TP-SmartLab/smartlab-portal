<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Ochrana pred Cross-Site Request Forgery.
 */
final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * Vygeneruje nový bezpečnostný token.
     */
    public static function generate(): string
    {
        $token = bin2hex(random_bytes(32));

        Session::set(self::SESSION_KEY, $token);

        return $token;
    }

    /**
     * Získa existujúci token alebo vytvorí nový.
     */
    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);

        if (!is_string($token) || $token === '') {
            return self::generate();
        }

        return $token;
    }

    /**
     * Overí platnosť prijatého tokenu.
     */
    public static function validate(?string $token): bool
    {
        $storedToken = Session::get(self::SESSION_KEY);

        return is_string($storedToken)
            && $storedToken !== ''
            && $token !== null
            && hash_equals($storedToken, $token);
    }
}