<?php

declare(strict_types=1);

namespace App\Exceptions;

class StorageCapabilityException extends HttpException
{
    public function __construct(string $message = 'This storage operation is disabled under the current hosting policy.')
    {
        parent::__construct($message, 501);
    }
}
