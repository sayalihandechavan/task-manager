<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Task;

final class TaskRepository extends BaseRepository
{
    private const COLUMNS = 't.id, t.user_id, t.title, t.description, t.status, t.priority,
                             t.category, t.due_date, t.created_at, t.updated_at,
                             u.name AS owner_name, u.email AS owner_email';

    /**
     * @param array{status?: ?string, userId?: ?int, search?: ?string} $filters
     * @return array{items: Task[], total: int}
     */
    public function paginate(array $filters, int $page, int $limit): array
    {
        [$where, $params] = $this->buildWhere($filters);

        $countStmt = $this->db()->prepare("SELECT COUNT(*) FROM tasks t $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Deferred join: page through the narrow covering index first, then fetch full rows for just this page.
        $sql = 'SELECT ' . self::COLUMNS . "
                FROM (
                    SELECT t.id FROM tasks t
                    $where
                    ORDER BY t.created_at DESC, t.id DESC
                    LIMIT :limit OFFSET :offset
                ) page
                JOIN tasks t ON t.id = page.id
                JOIN users u ON u.id = t.user_id
                ORDER BY t.created_at DESC, t.id DESC";

        $stmt = $this->db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map([Task::class, 'fromRow'], $stmt->fetchAll()),
            'total' => $total,
        ];
    }

    public function findById(int $id): ?Task
    {
        $stmt = $this->db()->prepare('SELECT ' . self::COLUMNS . ' FROM tasks t JOIN users u ON u.id = t.user_id WHERE t.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? Task::fromRow($row) : null;
    }

    public function create(int $userId, array $data): Task
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO tasks (user_id, title, description, status, priority, category, due_date)
             VALUES (:user_id, :title, :description, :status, :priority, :category, :due_date)'
        );
        $stmt->execute([
            'user_id'     => $userId,
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status'] ?? 'todo',
            'priority'    => $data['priority'] ?? 'medium',
            'category'    => $data['category'] ?? null,
            'due_date'    => $data['dueDate'] ?? null,
        ]);

        return $this->findById((int) $this->db()->lastInsertId());
    }

    public function update(int $id, array $data): Task
    {
        $stmt = $this->db()->prepare(
            'UPDATE tasks
             SET title = :title, description = :description, status = :status,
                 priority = :priority, category = :category, due_date = :due_date
             WHERE id = :id'
        );
        $stmt->execute([
            'id'          => $id,
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status'],
            'priority'    => $data['priority'],
            'category'    => $data['category'] ?? null,
            'due_date'    => $data['dueDate'] ?? null,
        ]);

        return $this->findById($id);
    }

    public function updateStatus(int $id, string $status): Task
    {
        $this->db()->prepare('UPDATE tasks SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $id]);

        return $this->findById($id);
    }

    public function delete(int $id): void
    {
        $this->db()->prepare('DELETE FROM tasks WHERE id = :id')->execute(['id' => $id]);
    }

    /** Status counts for the dashboard cards; uses the (user_id, status, ...) index when scoped. */
    public function countByStatus(?int $userId): array
    {
        $sql = 'SELECT status, COUNT(*) AS total FROM tasks';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE user_id = :user_id';
            $params['user_id'] = $userId;
        }
        $sql .= ' GROUP BY status';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        $counts = array_fill_keys(Task::STATUSES, 0);
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    private function buildWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['userId'])) {
            $conditions[] = 't.user_id = :user_id';
            $params['user_id'] = $filters['userId'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 't.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $conditions[] = 't.title LIKE :search';
            $params['search'] = '%' . addcslashes($filters['search'], '%_\\') . '%';
        }

        return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
    }
}
