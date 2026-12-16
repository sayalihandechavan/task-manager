<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Task;
use App\Services\TaskService;

final class TaskController
{
    private const DEFAULT_LIMIT = 10;
    private const MAX_LIMIT = 50;

    public function __construct(private readonly TaskService $tasks)
    {
    }

    public function index(Request $request): Response
    {
        $query = Validator::validate([
            'status' => $request->query('status'),
            'userId' => $request->query('userId'),
            'search' => $request->query('search'),
            'page'   => $request->query('page', '1'),
            'limit'  => $request->query('limit', (string) self::DEFAULT_LIMIT),
        ], [
            'status' => 'in:' . implode(',', Task::STATUSES),
            'userId' => 'integer',
            'search' => 'string|max:100',
            'page'   => 'integer',
            'limit'  => 'integer',
        ]);

        $page = max(1, (int) ($query['page'] ?? 1));
        $limit = min(self::MAX_LIMIT, max(1, (int) ($query['limit'] ?? self::DEFAULT_LIMIT)));

        $result = $this->tasks->list($request->user(), [
            'status' => $query['status'] ?? null,
            'userId' => isset($query['userId']) ? (int) $query['userId'] : null,
            'search' => $query['search'] ?? null,
        ], $page, $limit);

        return Response::json([
            'data' => array_map(static fn (Task $task): array => $task->toArray(), $result['items']),
            'meta' => [
                'page'       => $page,
                'limit'      => $limit,
                'total'      => $result['total'],
                'totalPages' => (int) ceil($result['total'] / $limit),
            ],
        ]);
    }

    public function summary(Request $request): Response
    {
        return Response::json(['data' => $this->tasks->summary($request->user())]);
    }

    public function show(Request $request): Response
    {
        $task = $this->tasks->find($request->user(), (int) $request->param('id'));

        return Response::json(['data' => $task->toArray()]);
    }

    public function store(Request $request): Response
    {
        $data = Validator::validate($request->all(), $this->rules() + ['userId' => 'integer']);
        $task = $this->tasks->create($request->user(), $data, $request->ip());

        return Response::created(['data' => $task->toArray()]);
    }

    public function update(Request $request): Response
    {
        $data = Validator::validate($request->all(), $this->rules(true));
        $task = $this->tasks->update($request->user(), (int) $request->param('id'), $data, $request->ip());

        return Response::json(['data' => $task->toArray()]);
    }

    public function updateStatus(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'status' => 'required|in:' . implode(',', Task::STATUSES),
        ]);
        $task = $this->tasks->updateStatus($request->user(), (int) $request->param('id'), $data['status'], $request->ip());

        return Response::json(['data' => $task->toArray()]);
    }

    public function destroy(Request $request): Response
    {
        $this->tasks->delete($request->user(), (int) $request->param('id'), $request->ip());

        return Response::noContent();
    }

    private function rules(bool $fullUpdate = false): array
    {
        $required = $fullUpdate ? 'required|' : '';

        return [
            'title'       => 'required|string|min:3|max:150',
            'description' => 'string|max:2000',
            'status'      => $required . 'in:' . implode(',', Task::STATUSES),
            'priority'    => $required . 'in:' . implode(',', Task::PRIORITIES),
            'category'    => 'string|max:50',
            'dueDate'     => 'date',
        ];
    }
}
