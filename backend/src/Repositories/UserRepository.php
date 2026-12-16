<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

final class UserRepository extends BaseRepository
{
    private const SELECT = 'SELECT u.id, u.name, u.email, u.password_hash, u.is_active, u.created_at, r.name AS role
                            FROM users u
                            JOIN roles r ON r.id = u.role_id';

    public function findById(int $id): ?User
    {
        $stmt = $this->db()->prepare(self::SELECT . ' WHERE u.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? User::fromRow($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->db()->prepare(self::SELECT . ' WHERE u.email = :email');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row ? User::fromRow($row) : null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db()->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);

        return (bool) $stmt->fetchColumn();
    }

    public function create(string $name, string $email, string $passwordHash, string $role = User::ROLE_USER): User
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO users (role_id, name, email, password_hash)
             SELECT id, :name, :email, :hash FROM roles WHERE name = :role'
        );
        $stmt->execute(['name' => $name, 'email' => $email, 'hash' => $passwordHash, 'role' => $role]);

        return $this->findById((int) $this->db()->lastInsertId());
    }

    public function touchLastLogin(int $id): void
    {
        $this->db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $id]);
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $this->db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
            ->execute(['hash' => $hash, 'id' => $id]);
    }

    /** Admin dashboard: every user with task counts per status in a single grouped query. */
    public function allWithTaskCounts(): array
    {
        $sql = "SELECT u.id, u.name, u.email, r.name AS role, u.created_at,
                       COUNT(t.id)                        AS total,
                       COALESCE(SUM(t.status = 'todo'), 0)        AS todo,
                       COALESCE(SUM(t.status = 'in-progress'), 0) AS in_progress,
                       COALESCE(SUM(t.status = 'done'), 0)        AS done
                FROM users u
                JOIN roles r      ON r.id = u.role_id
                LEFT JOIN tasks t ON t.user_id = u.id
                GROUP BY u.id, u.name, u.email, r.name, u.created_at
                ORDER BY total DESC, u.name";

        return array_map(static fn (array $row): array => [
            'id'        => (int) $row['id'],
            'name'      => $row['name'],
            'email'     => $row['email'],
            'role'      => $row['role'],
            'createdAt' => $row['created_at'],
            'taskCounts' => [
                'total'      => (int) $row['total'],
                'todo'       => (int) $row['todo'],
                'inProgress' => (int) $row['in_progress'],
                'done'       => (int) $row['done'],
            ],
        ], $this->db()->query($sql)->fetchAll());
    }
}
