<?php

declare(strict_types=1);

namespace App\Services\Ai;

interface TaskSuggesterInterface
{
    public function suggest(string $title, ?string $description): TaskSuggestion;
}
