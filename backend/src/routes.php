<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AiController;
use App\Controllers\AuthController;
use App\Controllers\TaskController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;

return static function (Router $router): void {
    $csrf = CsrfMiddleware::class;
    $auth = AuthMiddleware::class;
    $admin = RoleMiddleware::class . ':admin';

    $router->get('/api/health', [AuthController::class, 'csrf']);
    $router->get('/api/auth/csrf', [AuthController::class, 'csrf']);
    $router->post('/api/auth/register', [AuthController::class, 'register'], [$csrf]);
    $router->post('/api/auth/login', [AuthController::class, 'login'], [$csrf]);
    $router->post('/api/auth/forgot-password', [AuthController::class, 'forgotPassword'], [$csrf]);
    $router->post('/api/auth/reset-password', [AuthController::class, 'resetPassword'], [$csrf]);
    $router->post('/api/auth/logout', [AuthController::class, 'logout'], [$auth, $csrf]);
    $router->get('/api/auth/me', [AuthController::class, 'me'], [$auth]);

    $router->get('/api/tasks', [TaskController::class, 'index'], [$auth]);
    $router->get('/api/tasks/summary', [TaskController::class, 'summary'], [$auth]);
    $router->post('/api/tasks', [TaskController::class, 'store'], [$auth, $csrf]);
    $router->get('/api/tasks/{id}', [TaskController::class, 'show'], [$auth]);
    $router->put('/api/tasks/{id}', [TaskController::class, 'update'], [$auth, $csrf]);
    $router->patch('/api/tasks/{id}/status', [TaskController::class, 'updateStatus'], [$auth, $csrf]);
    $router->delete('/api/tasks/{id}', [TaskController::class, 'destroy'], [$auth, $csrf]);

    $router->post('/api/ai/suggest', [AiController::class, 'suggest'], [$auth, $csrf]);

    $router->get('/api/admin/users', [AdminController::class, 'users'], [$auth, $admin]);
    $router->get('/api/admin/audit-logs', [AdminController::class, 'auditLogs'], [$auth, $admin]);
};
