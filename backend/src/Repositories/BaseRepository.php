<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

abstract class BaseRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    protected function db(): PDO
    {
        return $this->database->connection();
    }
}
