<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Models\User;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;

final class AuthService
{
    private const RESET_TTL_MINUTES = 30;
    private const RESET_MAX_PER_WINDOW = 3;
    private const RESET_WINDOW_MINUTES = 15;

    public function __construct(
        private readonly UserRepository $users,
        private readonly Session $session,
        private readonly PasswordResetRepository $passwordResets,
    ) {
    }

    public function register(string $name, string $email, string $password): User
    {
        $email = strtolower($email);

        if ($this->users->emailExists($email)) {
            throw new ValidationException(['email' => ['This email is already registered.']]);
        }

        $user = $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        $this->session->login($user->id);

        return $user;
    }

    public function login(string $email, string $password): User
    {
        $user = $this->users->findByEmail(strtolower($email));

        // Verify against a dummy hash when the user is unknown so response time does not reveal which emails exist.
        $hash = $user?->passwordHash ?? '$2y$10$8n1KCzFMzEbNUZJaGuuBz.M0jjXcmwEezWdOoA2MT8XbtUpy1oV0G';
        $valid = password_verify($password, $hash);

        if ($user === null || !$valid) {
            throw HttpException::unauthorized('Invalid email or password.');
        }
        if (!$user->isActive) {
            throw HttpException::forbidden('This account has been disabled.');
        }

        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash($user->id, password_hash($password, PASSWORD_DEFAULT));
        }

        $this->session->login($user->id);
        $this->users->touchLastLogin($user->id);

        return $user;
    }

    /** Returns the plain token to send to the user, or null when nothing should be sent. Only a SHA-256 hash is stored. */
    public function requestPasswordReset(string $email): ?string
    {
        $user = $this->users->findByEmail(strtolower($email));

        if (
            $user === null
            || !$user->isActive
            || $this->passwordResets->countRecent($user->id, self::RESET_WINDOW_MINUTES) >= self::RESET_MAX_PER_WINDOW
        ) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $this->passwordResets->create($user->id, hash('sha256', $token), self::RESET_TTL_MINUTES);

        return $token;
    }

    public function resetPassword(string $token, string $password): void
    {
        $userId = $this->passwordResets->findValidUserId(hash('sha256', $token));

        if ($userId === null) {
            throw new ValidationException(['token' => ['This reset link is invalid or has expired.']]);
        }

        $this->users->updatePasswordHash($userId, password_hash($password, PASSWORD_DEFAULT));
        $this->passwordResets->deleteForUser($userId);
    }

    public function logout(): void
    {
        $this->session->destroy();
    }
}
