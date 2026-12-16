<?php

declare(strict_types=1);

use Anthropic\Client;
use App\Controllers\AdminController;
use App\Controllers\AiController;
use App\Controllers\AuthController;
use App\Controllers\TaskController;
use App\Core\Container;
use App\Core\Database;
use App\Core\Env;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Repositories\AuditLogRepository;
use App\Repositories\PasswordResetRepository;
use App\Repositories\TaskRepository;
use App\Repositories\UserRepository;
use App\Services\Ai\ClaudeTaskSuggester;
use App\Services\Ai\KeywordTaskSuggester;
use App\Services\Ai\TaskSuggesterInterface;
use App\Services\AuthService;
use App\Services\Mail\LogMailer;
use App\Services\Mail\MailerInterface;
use App\Services\Mail\SmtpMailer;
use App\Services\TaskService;

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
}

Env::load(dirname(__DIR__) . '/.env');
$config = require dirname(__DIR__) . '/config/config.php';

$container = new Container();

$container->singleton('config', fn () => (object) $config);
$container->singleton(Database::class, fn () => new Database($config['db']));
$container->singleton(Session::class, fn () => new Session($config['session']));

$container->singleton(UserRepository::class, fn (Container $c) => new UserRepository($c->get(Database::class)));
$container->singleton(TaskRepository::class, fn (Container $c) => new TaskRepository($c->get(Database::class)));
$container->singleton(AuditLogRepository::class, fn (Container $c) => new AuditLogRepository($c->get(Database::class)));
$container->singleton(PasswordResetRepository::class, fn (Container $c) => new PasswordResetRepository($c->get(Database::class)));

$container->singleton(MailerInterface::class, fn () => $config['mail']['host']
    ? new SmtpMailer($config['mail'])
    : new LogMailer());
$container->singleton(AuthService::class, fn (Container $c) => new AuthService(
    $c->get(UserRepository::class),
    $c->get(Session::class),
    $c->get(PasswordResetRepository::class),
));
$container->singleton(TaskService::class, fn (Container $c) => new TaskService(
    $c->get(TaskRepository::class),
    $c->get(UserRepository::class),
    $c->get(AuditLogRepository::class),
));
$container->singleton(TaskSuggesterInterface::class, function () use ($config) {
    $fallback = new KeywordTaskSuggester();

    return $config['ai']['api_key'] && class_exists(Client::class)
        ? new ClaudeTaskSuggester(new Client(apiKey: $config['ai']['api_key']), $config['ai']['model'], $fallback)
        : $fallback;
});

$container->singleton(AuthMiddleware::class, fn (Container $c) => new AuthMiddleware(
    $c->get(Session::class),
    $c->get(UserRepository::class),
));
$container->singleton(CsrfMiddleware::class, fn (Container $c) => new CsrfMiddleware($c->get(Session::class)));
$container->singleton(RoleMiddleware::class, fn () => new RoleMiddleware());

$container->singleton(AuthController::class, fn (Container $c) => new AuthController(
    $c->get(AuthService::class),
    $c->get(Session::class),
    $c->get(MailerInterface::class),
    $config['app']['url'],
    $config['app']['debug'] && !$config['mail']['host'],
));
$container->singleton(TaskController::class, fn (Container $c) => new TaskController($c->get(TaskService::class)));
$container->singleton(AdminController::class, fn (Container $c) => new AdminController(
    $c->get(UserRepository::class),
    $c->get(AuditLogRepository::class),
));
$container->singleton(AiController::class, fn (Container $c) => new AiController($c->get(TaskSuggesterInterface::class)));

return $container;
