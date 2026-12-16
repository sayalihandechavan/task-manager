<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\HttpException;
use App\Repositories\UserRepository;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Session $session,
        private readonly UserRepository $users,
    ) {
    }

    public function handle(Request $request, ?string $argument = null): void
    {
        $userId = $this->session->userId();
        $user = $userId === null ? null : $this->users->findById($userId);

        if ($user === null || !$user->isActive) {
            throw HttpException::unauthorized();
        }

        $request->setUser($user);
    }
}
