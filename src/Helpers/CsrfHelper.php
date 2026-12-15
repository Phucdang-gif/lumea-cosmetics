<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Helper sinh và kiểm tra CSRF token cho form POST và request AJAX/Fetch.
 */
class CsrfHelper
{
    private const SESSION_KEY = '_csrf_tokens';

    private static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    public static function token(string $scope = 'default'): string
    {
        self::ensureSession();
        if (
            !isset($_SESSION[self::SESSION_KEY][$scope])
            || !is_string($_SESSION[self::SESSION_KEY][$scope])
            || $_SESSION[self::SESSION_KEY][$scope] === ''
        ) {
            $_SESSION[self::SESSION_KEY][$scope] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY][$scope];
    }

    public static function input(string $scope = 'default'): string
    {
        $token = FormatHelper::e(self::token($scope));
        return '<input type="hidden" name="_csrf" value="' . $token . '">';
    }

    public static function verify(?string $submittedToken, string $scope = 'default'): bool
    {
        self::ensureSession();
        if ($submittedToken === null || $submittedToken === '') {
            return false;
        }
        $expected = $_SESSION[self::SESSION_KEY][$scope] ?? null;
        if (!is_string($expected) || $expected === '') {
            return false;
        }

        return hash_equals($expected, $submittedToken);
    }

    public static function extractFromRequest(?array $jsonBody = null): ?string
    {
        if (isset($_POST['_csrf']) && is_string($_POST['_csrf'])) {
            return $_POST['_csrf'];
        }
        if ($jsonBody !== null && isset($jsonBody['_csrf']) && is_string($jsonBody['_csrf'])) {
            return $jsonBody['_csrf'];
        }
        if (!empty($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        return null;
    }

    public static function verifyRequest(string $scope = 'default', ?array $jsonBody = null): bool
    {
        return self::verify(self::extractFromRequest($jsonBody), $scope);
    }
}
