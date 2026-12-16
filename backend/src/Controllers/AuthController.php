<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\AuthService;
use App\Services\Mail\MailerInterface;
use Throwable;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly Session $session,
        private readonly MailerInterface $mailer,
        private readonly string $appUrl,
        private readonly bool $exposeResetLink,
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

    public function forgotPassword(Request $request): Response
    {
        $data = Validator::validate($request->all(), ['email' => 'required|string|email|max:190']);

        $body = ['message' => 'If an account exists for this email, a password reset link has been sent.'];
        $token = $this->auth->requestPasswordReset($data['email']);

        if ($token !== null) {
            $link = rtrim($this->appUrl, '/') . '/reset-password/' . $token;
            try {
                $this->mailer->send(
                    $data['email'],
                    'Reset your TaskFlow password',
                    "Hi,\n\nWe received a request to reset your password. Open this link within 30 minutes:\n\n$link\n\n"
                    . "If you did not request this, you can ignore this email.\n\nTaskFlow",
                );
            } catch (Throwable $e) {
                error_log('Password reset email failed: ' . $e->getMessage());
            }
            if ($this->exposeResetLink) {
                $body['resetUrl'] = $link;
            }
        }

        return Response::json($body);
    }

    public function resetPassword(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'token'    => 'required|string|min:64|max:64',
            'password' => 'required|string|min:8|max:72|password',
        ]);

        $this->auth->resetPassword($data['token'], $data['password']);

        return Response::json(['message' => 'Your password has been reset. You can now sign in.']);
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
