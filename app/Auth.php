<?php
declare(strict_types=1);

/** 后台登录态 */
final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $user = Db::first('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return false;
        }

        $_SESSION['admin'] = [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
        ];
        session_regenerate_id(true);
        Db::update('users', ['last_login_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
        return true;
    }

    public static function check(): bool
    {
        return !empty($_SESSION['admin']);
    }

    public static function user(): ?array
    {
        return $_SESSION['admin'] ?? null;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin']);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Please sign in to the admin console.');
            redirect('/admin/login');
        }
    }
}
