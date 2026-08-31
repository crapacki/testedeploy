<?php

declare(strict_types=1);

final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 10;

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        static $cached = null;

        if ($cached === null) {
            $cached = UserRepository::findById((string) $_SESSION['user_id']);

            if ($cached === null || !$cached['active']) {
                self::logout();
                return null;
            }
        }

        return $cached;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();

        return $user !== null && $user['role'] === 'admin';
    }

    public static function requireLogin(): array
    {
        $user = self::user();

        if ($user === null) {
            redirect(base_path('login.php'));
        }

        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireLogin();

        if ($user['role'] !== 'admin') {
            http_response_code(403);
            exit('Acesso restrito a administradores.');
        }

        return $user;
    }

    private static function isLocked(string $email): bool
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE email = :email AND succeeded = false
               AND attempted_at > now() - make_interval(mins => :minutes)"
        );
        $stmt->execute(['email' => $email, 'minutes' => self::LOCKOUT_MINUTES]);

        return (int) $stmt->fetchColumn() >= self::MAX_ATTEMPTS;
    }

    private static function recordAttempt(string $email, bool $succeeded): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO login_attempts (email, succeeded) VALUES (:email, :succeeded)'
        );
        $stmt->execute(['email' => $email, 'succeeded' => pg_bool($succeeded)]);
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public static function attemptLogin(string $email, string $password): array
    {
        $email = mb_strtolower(trim($email));

        if ($email === '' || $password === '') {
            return ['ok' => false, 'error' => 'Informe e-mail e senha.'];
        }

        if (self::isLocked($email)) {
            return [
                'ok' => false,
                'error' => 'Muitas tentativas de login. Tente novamente em alguns minutos.',
            ];
        }

        $user = UserRepository::findByEmail($email);

        if ($user === null || !$user['active'] || !password_verify($password, $user['password_hash'])) {
            self::recordAttempt($email, false);

            return ['ok' => false, 'error' => 'E-mail ou senha invalidos.'];
        }

        self::recordAttempt($email, true);

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];

        return ['ok' => true];
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie('PHPSESSID', '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
    }
}
