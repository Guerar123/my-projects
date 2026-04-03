<?php
declare(strict_types=1);

require_once __DIR__ . '/Session.php';

class Auth
{
    public static function user(): ?array
    {
        Session::start();
        return Session::get('user');
    }

    public static function requireLogin(string $redirect = "/guerra_palace/assets/auth/login.php"): void
    {
        if (!self::user()) {
            header("Location: " . $redirect);
            exit;
        }
    }

    public static function requireAdmin(string $redirect = "/guerra_palace/assets/auth/login.php"): void
    {
        self::requireLogin($redirect);
        $u = self::user();
        if (!$u || ($u['role'] ?? '') !== 'ADMIN') {
            header("Location: " . $redirect);
            exit;
        }
    }
}
