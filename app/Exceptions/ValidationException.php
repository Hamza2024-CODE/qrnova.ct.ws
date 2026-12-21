<?php

declare(strict_types=1);

namespace App\Exceptions;

class ValidationException extends HttpException
{
    /** @var array<string, array<int, string>> */
    private array $errors;

    /**
     * @param array<string, array<int, string>> $errors
     */
    public function __construct(array $errors, string $message = 'Validation failed.')
    {
        parent::__construct($message, 422);
        $this->errors = $errors;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
