<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Exceptions\HttpException;

final class RoleMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, ?string $argument = null): void
    {
        $allowed = explode(',', (string) $argument);

        if (!in_array($request->user()->role, $allowed, true)) {
            throw HttpException::forbidden();
        }
    }
}
