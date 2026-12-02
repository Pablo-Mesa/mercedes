<?php

final class CsrfProtection
{
    private const SESSION_KEY = 'csrf_token';

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('La sesión debe estar activa para generar un token CSRF.');
        }

        if (!isset($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function rotate(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('La sesión debe estar activa para renovar el token CSRF.');
        }

        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="' . self::SESSION_KEY . '" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function isValidRequest(): bool
    {
        $expected = $_SESSION[self::SESSION_KEY] ?? null;
        $submitted = $_POST[self::SESSION_KEY] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        return is_string($expected)
            && is_string($submitted)
            && hash_equals($expected, $submitted);
    }
}
