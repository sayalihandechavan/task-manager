<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Models\Task;
use App\Models\User;
use App\Repositories\AuditLogRepository;
use App\Repositories\TaskRepository;
use App\Repositories\UserRepository;

final class TaskService
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly UserRepository $users,
        private readonly AuditLogRepository $auditLogs,
    ) {
    }

    public function list(User $actor, array $filters, int $page, int $limit): array
    {
        if (!$actor->isAdmin()) {
            $filters['userId'] = $actor->id;
        }

        return $this->tasks->paginate($filters, $page, $limit);
    }

    public function summary(User $actor): array
    {
        return $this->tasks->countByStatus($actor->isAdmin() ? null : $actor->id);
    }

    public function find(User $actor, int $id): Task
    {
        $task = $this->tasks->findById($id) ?? throw HttpException::notFound('Task not found.');

        if (!$actor->isAdmin() && !$task->isOwnedBy($actor)) {
            throw HttpException::forbidden('You can only access your own tasks.');
        }

        return $task;
    }

    public function create(User $actor, array $data, string $ip): Task
    {
        $ownerId = $actor->id;

        if ($actor->isAdmin() && !empty($data['userId'])) {
            $ownerId = (int) $data['userId'];
            if ($this->users->findById($ownerId) === null) {
                throw new ValidationException(['userId' => ['The selected user does not exist.']]);
            }
        }

        $task = $this->tasks->create($ownerId, $data);
        $this->auditIfForeign($actor, $task, 'task.create', $ip);

        return $task;
    }

    public function update(User $actor, int $id, array $data, string $ip): Task
    {
        $task = $this->find($actor, $id);
        $updated = $this->tasks->update($task->id, $data);
        $this->auditIfForeign($actor, $task, 'task.update', $ip, ['before' => $task->toArray()]);

        return $updated;
    }

    public function updateStatus(User $actor, int $id, string $status, string $ip): Task
    {
        $task = $this->find($actor, $id);
        $updated = $this->tasks->updateStatus($task->id, $status);
        $this->auditIfForeign($actor, $task, 'task.status', $ip, ['from' => $task->status, 'to' => $status]);

        return $updated;
    }

    public function delete(User $actor, int $id, string $ip): void
    {
        $task = $this->find($actor, $id);
        $this->tasks->delete($task->id);
        $this->auditIfForeign($actor, $task, 'task.delete', $ip, ['title' => $task->title]);
    }

    private function auditIfForeign(User $actor, Task $task, string $action, string $ip, array $details = []): void
    {
        if ($actor->isAdmin() && !$task->isOwnedBy($actor)) {
            $this->auditLogs->record($actor->id, $action, 'task', $task->id, $details + ['ownerId' => $task->userId], $ip);
        }
    }
}
