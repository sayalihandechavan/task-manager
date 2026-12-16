<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const CSRF_COOKIE = 'XSRF-TOKEN';

    public function __construct(private readonly array $config)
    {
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) $this->config['idle_timeout']);

        session_name($this->config['name']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $this->config['secure_cookie'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        if ($this->isExpired()) {
            $this->destroy();
            session_start();
        }

        $_SESSION['last_activity'] = time();
        $this->ensureCsrfToken();
    }

    public function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['created_at'] = time();
        $_SESSION['last_activity'] = time();
        $this->rotateCsrfToken();
    }

    public function userId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public function destroy(): void
    {
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $params['path'],
            'secure'   => $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_destroy();
    }

    public function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ?? '';
    }

    public function isValidCsrfToken(?string $token): bool
    {
        return $token !== null && $this->csrfToken() !== '' && hash_equals($this->csrfToken(), $token);
    }

    private function isExpired(): bool
    {
        $now = time();
        $lastActivity = $_SESSION['last_activity'] ?? $now;
        $createdAt = $_SESSION['created_at'] ?? $now;

        return ($now - $lastActivity) > $this->config['idle_timeout']
            || ($now - $createdAt) > $this->config['absolute_timeout'];
    }

    private function ensureCsrfToken(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $this->rotateCsrfToken();
            return;
        }
        $this->sendCsrfCookie();
    }

    private function rotateCsrfToken(): void
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $this->sendCsrfCookie();
    }

    private function sendCsrfCookie(): void
    {
        setcookie(self::CSRF_COOKIE, $_SESSION['csrf_token'], [
            'expires'  => 0,
            'path'     => '/',
            'secure'   => $this->config['secure_cookie'],
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}
