<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\Ai\TaskSuggesterInterface;

final class AiController
{
    public function __construct(private readonly TaskSuggesterInterface $suggester)
    {
    }

    public function suggest(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'title'       => 'required|string|min:3|max:150',
            'description' => 'string|max:2000',
        ]);

        $suggestion = $this->suggester->suggest($data['title'], $data['description'] ?? null);

        return Response::json(['data' => $suggestion->toArray()]);
    }
}
