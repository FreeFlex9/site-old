<?php

if (!defined('FREEFLEX_SESSION_LIFETIME')) {
    define('FREEFLEX_SESSION_LIFETIME', 60 * 60 * 24 * 30);
}

if (!function_exists('freeflex_start_session')) {
    function freeflex_start_session(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            freeflex_refresh_session_cookie();
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

        ini_set('session.gc_maxlifetime', (string) FREEFLEX_SESSION_LIFETIME);
        ini_set('session.cookie_lifetime', (string) FREEFLEX_SESSION_LIFETIME);
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $isHttps ? '1' : '0');
        ini_set('session.cookie_samesite', 'Lax');

        session_set_cookie_params([
            'lifetime' => FREEFLEX_SESSION_LIFETIME,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        freeflex_refresh_session_cookie();
    }
}

if (!function_exists('freeflex_refresh_session_cookie')) {
    function freeflex_refresh_session_cookie(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !ini_get('session.use_cookies')) {
            return;
        }

        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + FREEFLEX_SESSION_LIFETIME,
            'path' => $params['path'] ?? '/',
            'domain' => $params['domain'] ?? '',
            'secure' => !empty($params['secure']),
            'httponly' => !empty($params['httponly']),
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
}
