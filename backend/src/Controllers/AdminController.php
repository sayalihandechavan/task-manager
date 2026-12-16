<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\AuditLogRepository;
use App\Repositories\UserRepository;

final class AdminController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuditLogRepository $auditLogs,
    ) {
    }

    public function users(Request $request): Response
    {
        return Response::json(['data' => $this->users->allWithTaskCounts()]);
    }

    public function auditLogs(Request $request): Response
    {
        return Response::json(['data' => $this->auditLogs->latest()]);
    }
}
