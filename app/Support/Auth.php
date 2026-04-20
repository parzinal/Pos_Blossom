<?php
declare(strict_types=1);

namespace App\Support;

final class Auth
{
    private const USER_KEY = 'auth_user';

    public static function user(): ?array
    {
        $user = $_SESSION[self::USER_KEY] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        if ($user === null) {
            return null;
        }

        return isset($user['user_id']) ? (int) $user['user_id'] : null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user['role'] ?? null;
    }

    public static function branchId(): ?int
    {
        $user = self::user();
        if ($user === null) {
            return null;
        }

        if (!isset($user['branch_id']) || $user['branch_id'] === null) {
            return 1;
        }

        return (int) $user['branch_id'];
    }

    public static function login(array $user): void
    {
        $branchId = isset($user['branch_id']) && $user['branch_id'] !== null
            ? (int) $user['branch_id']
            : 1;

        $_SESSION[self::USER_KEY] = [
            'user_id' => (int) $user['user_id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'branch_id' => $branchId,
            'branch_name' => isset($user['branch_name']) && $user['branch_name'] !== null
                ? (string) $user['branch_name']
                : 'Main Branch',
        ];

        $_SESSION['_shift_started_at'] = date(DATE_ATOM);

        $_SESSION['_last_activity'] = time();
        $_SESSION['_last_regenerated'] = time();
        session_regenerate_id(true);
    }

    public static function shiftStartedAt(): ?string
    {
        $raw = $_SESSION['_shift_started_at'] ?? null;
        return is_string($raw) && $raw !== '' ? $raw : null;
    }

    public static function logout(): void
    {
        unset($_SESSION[self::USER_KEY]);
        unset($_SESSION['_last_activity'], $_SESSION['_last_regenerated'], $_SESSION['_shift_started_at']);
        session_regenerate_id(true);
    }

    public static function dashboardPath(): string
    {
        return match (self::role()) {
            'admin' => '/admin/dashboard',
            'staff' => '/staff/dashboard',
            default => '/login',
        };
    }

    public static function enforceSessionSecurity(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $now = time();
        $timeout = (int) config('auth.session_lifetime', 1800);
        $regenerateEvery = (int) config('auth.session_regenerate_interval', 300);

        $lastActivity = (int) ($_SESSION['_last_activity'] ?? $now);
        if ($timeout > 0 && ($now - $lastActivity) > $timeout) {
            self::logout();
            flash('error', 'Session expired. Please log in again.');
            return;
        }

        $_SESSION['_last_activity'] = $now;

        $lastRegenerated = (int) ($_SESSION['_last_regenerated'] ?? 0);
        if ($regenerateEvery > 0 && ($now - $lastRegenerated) >= $regenerateEvery) {
            session_regenerate_id(true);
            $_SESSION['_last_regenerated'] = $now;
        }
    }
}
