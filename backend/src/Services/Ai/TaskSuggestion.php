<?php

declare(strict_types=1);

namespace App\Services\Ai;

final class TaskSuggestion
{
    public const CATEGORIES = ['Work', 'Personal', 'Bug', 'Feature', 'Meeting', 'Learning', 'Finance', 'Health', 'Admin', 'Other'];

    public function __construct(
        public readonly string $priority,
        public readonly string $category,
        public readonly string $reason,
        public readonly string $source,
    ) {
    }

    public function toArray(): array
    {
        return [
            'priority' => $this->priority,
            'category' => $this->category,
            'reason'   => $this->reason,
            'source'   => $this->source,
        ];
    }
}
