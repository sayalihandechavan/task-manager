<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\HttpException;

final class CsrfMiddleware implements MiddlewareInterface
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(private readonly Session $session)
    {
    }

    public function handle(Request $request, ?string $argument = null): void
    {
        if (in_array($request->method(), self::SAFE_METHODS, true)) {
            return;
        }

        if (!$this->session->isValidCsrfToken($request->header('X-XSRF-TOKEN'))) {
            throw new HttpException('Invalid or missing CSRF token.', 403);
        }
    }
}
