<?php

declare(strict_types=1);

namespace App\Repositories;

final class PasswordResetRepository extends BaseRepository
{
    public function create(int $userId, string $tokenHash, int $ttlMinutes): void
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, NOW() + INTERVAL :ttl MINUTE)'
        );
        $stmt->bindValue('user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue('token_hash', $tokenHash);
        $stmt->bindValue('ttl', $ttlMinutes, \PDO::PARAM_INT);
        $stmt->execute();
    }

    public function findValidUserId(string $tokenHash): ?int
    {
        $stmt = $this->db()->prepare(
            'SELECT user_id FROM password_resets WHERE token_hash = :token_hash AND expires_at > NOW()'
        );
        $stmt->execute(['token_hash' => $tokenHash]);
        $userId = $stmt->fetchColumn();

        return $userId === false ? null : (int) $userId;
    }

    public function countRecent(int $userId, int $minutes): int
    {
        $stmt = $this->db()->prepare(
            'SELECT COUNT(*) FROM password_resets
             WHERE user_id = :user_id AND created_at > NOW() - INTERVAL :minutes MINUTE'
        );
        $stmt->bindValue('user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue('minutes', $minutes, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function deleteForUser(int $userId): void
    {
        $this->db()->prepare('DELETE FROM password_resets WHERE user_id = :user_id')->execute(['user_id' => $userId]);
    }
}
