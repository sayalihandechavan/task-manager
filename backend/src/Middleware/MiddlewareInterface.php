<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;

interface MiddlewareInterface
{
    /** Throws an HttpException to stop the request; returns normally to continue. */
    public function handle(Request $request, ?string $argument = null): void;
}
