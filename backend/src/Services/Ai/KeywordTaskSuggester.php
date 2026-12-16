<?php

declare(strict_types=1);

namespace App\Services\Ai;

/** Offline fallback used when no API key is configured or the AI call fails. */
final class KeywordTaskSuggester implements TaskSuggesterInterface
{
    private const CATEGORY_KEYWORDS = [
        'Bug'      => ['bug', 'fix', 'error', 'crash', 'issue', 'broken'],
        'Feature'  => ['feature', 'implement', 'add', 'build', 'create'],
        'Meeting'  => ['meeting', 'call', 'sync', 'standup', 'demo', 'interview'],
        'Learning' => ['learn', 'study', 'course', 'read', 'tutorial'],
        'Finance'  => ['pay', 'bill', 'invoice', 'tax', 'budget', 'salary'],
        'Health'   => ['doctor', 'gym', 'workout', 'medicine', 'health'],
        'Admin'    => ['review', 'approve', 'audit', 'password', 'access'],
        'Personal' => ['buy', 'family', 'home', 'birthday', 'grocery'],
    ];

    private const HIGH_PRIORITY = ['urgent', 'urgently', 'asap', 'critical', 'today', 'immediately', 'blocker', 'production', 'deadline'];
    private const LOW_PRIORITY = ['someday', 'maybe', 'later', 'optional', 'nice to have', 'typo'];

    public function suggest(string $title, ?string $description): TaskSuggestion
    {
        $text = strtolower($title . ' ' . $description);

        $category = 'Other';
        foreach (self::CATEGORY_KEYWORDS as $name => $keywords) {
            if ($this->containsAny($text, $keywords)) {
                $category = $name;
                break;
            }
        }

        $priority = match (true) {
            $this->containsAny($text, self::HIGH_PRIORITY) => 'high',
            $this->containsAny($text, self::LOW_PRIORITY)  => 'low',
            default                                        => 'medium',
        };

        return new TaskSuggestion($priority, $category, 'Suggested by keyword rules (AI not configured).', 'rules');
    }

    private function containsAny(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/', $text)) {
                return true;
            }
        }
        return false;
    }
}
