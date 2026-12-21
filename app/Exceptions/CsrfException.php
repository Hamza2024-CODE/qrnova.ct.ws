<?php

declare(strict_types=1);

namespace App\Exceptions;

class CsrfException extends HttpException
{
    public function __construct(string $message = 'Invalid or expired security token.')
    {
        parent::__construct($message, 419);
    }
}
