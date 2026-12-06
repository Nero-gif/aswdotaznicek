<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Pomocné funkce pro escapování, session, CSRF ochranu a načtení konfigurace.
 */
final class Helpers
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }

        return isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function csrfToken(): string
    {
        self::startSession();

        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        self::startSession();

        if (!is_string($token) || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function loadConfig(string $rootDir): array
    {
        $configPath = $rootDir . '/config/config.php';
        if (!is_file($configPath)) {
            throw new RuntimeException('CONFIG_MISSING');
        }

        $config = require $configPath;
        if (!is_array($config)) {
            throw new RuntimeException('Konfigurační soubor musí vracet pole.');
        }

        return $config;
    }

    public static function clientIpHash(string $salt): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        if (!is_string($ip) || $ip === '') {
            return null;
        }

        return hash('sha256', $ip . '|' . $salt);
    }

    public static function userAgent(): ?string
    {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
        if (!is_string($ua) || $ua === '') {
            return null;
        }

        return mb_substr($ua, 0, 255);
    }

    /**
     * Přidá cache-busting parametr ?v=<filemtime> k statickým souborům v public/.
     */
    public static function asset(string $relativePath): string
    {
        $cleanPath = ltrim($relativePath, '/');
        $fullPath = dirname(__DIR__) . '/public/' . $cleanPath;
        $version = is_file($fullPath) ? (string) filemtime($fullPath) : '1';

        return $cleanPath . '?v=' . $version;
    }

    /**
     * Inline skript do <head> pro okamžité nastavení motivu bez probliknutí.
     */
    public static function themeInitScript(): string
    {
        return <<<'HTML'
<script>
(function () {
    try {
        var saved = localStorage.getItem('theme');
        if (saved === 'light' || saved === 'dark') {
            document.documentElement.setAttribute('data-theme', saved);
            return;
        }
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) {
            document.documentElement.setAttribute('data-theme', 'light');
        } else {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    } catch (e) {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
})();
</script>
HTML;
    }
}
