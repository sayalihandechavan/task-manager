<?php

declare(strict_types=1);

namespace App\Models;

final class Task
{
    public const STATUSES = ['todo', 'in-progress', 'done'];
    public const PRIORITIES = ['low', 'medium', 'high'];

    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly string $title,
        public readonly ?string $description,
        public readonly string $status,
        public readonly string $priority,
        public readonly ?string $category,
        public readonly ?string $dueDate,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?string $ownerName = null,
        public readonly ?string $ownerEmail = null,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            $row['title'],
            $row['description'],
            $row['status'],
            $row['priority'],
            $row['category'],
            $row['due_date'],
            $row['created_at'],
            $row['updated_at'],
            $row['owner_name'] ?? null,
            $row['owner_email'] ?? null,
        );
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->userId === $user->id;
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'userId'      => $this->userId,
            'title'       => $this->title,
            'description' => $this->description,
            'status'      => $this->status,
            'priority'    => $this->priority,
            'category'    => $this->category,
            'dueDate'     => $this->dueDate,
            'createdAt'   => $this->createdAt,
            'updatedAt'   => $this->updatedAt,
            'owner'       => $this->ownerName === null ? null : [
                'id'    => $this->userId,
                'name'  => $this->ownerName,
                'email' => $this->ownerEmail,
            ],
        ];
    }
}
