<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class HttpException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $status = 500,
        private readonly array $details = [],
    ) {
        parent::__construct($message, $status);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getDetails(): array
    {
        return $this->details;
    }

    public static function unauthorized(string $message = 'Authentication required.'): self
    {
        return new self($message, 401);
    }

    public static function forbidden(string $message = 'You are not allowed to perform this action.'): self
    {
        return new self($message, 403);
    }

    public static function notFound(string $message = 'Resource not found.'): self
    {
        return new self($message, 404);
    }
}
