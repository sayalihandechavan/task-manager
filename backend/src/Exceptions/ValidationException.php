<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ValidationException extends HttpException
{
    public function __construct(array $errors)
    {
        parent::__construct('The given data was invalid.', 422, $errors);
    }
}
