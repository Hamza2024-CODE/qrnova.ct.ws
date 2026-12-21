<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base repository isolating all PDO queries outside controllers and services.
 */
abstract class BaseRepository
{
    protected Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }
}
