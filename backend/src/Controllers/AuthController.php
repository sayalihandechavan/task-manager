<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\AuthService;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly Session $session,
    ) {
    }

    public function register(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'name'     => 'required|string|min:2|max:100',
            'email'    => 'required|string|email|max:190',
            'password' => 'required|string|min:8|max:72|password',
        ]);

        $user = $this->auth->register($data['name'], $data['email'], $data['password']);

        return Response::created(['user' => $user->toArray()]);
    }

    public function login(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'email'    => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = $this->auth->login($data['email'], $data['password']);

        return Response::json(['user' => $user->toArray()]);
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();

        return Response::noContent();
    }

    public function me(Request $request): Response
    {
        return Response::json(['user' => $request->user()->toArray()]);
    }

    /** Lets the SPA obtain the XSRF-TOKEN cookie before its first state-changing request. */
    public function csrf(Request $request): Response
    {
        return Response::noContent();
    }
}
