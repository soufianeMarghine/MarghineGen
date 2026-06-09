<?php

namespace MarghineILabs\MarghineGen\Exceptions;

use RuntimeException;

class SchemaValidationException extends RuntimeException
{
    protected array $validationErrors;

    public function __construct(array $errors)
    {
        $this->validationErrors = $errors;
        parent::__construct(
            'MarghineGen schema validation failed with '.count($errors)." error(s):\n"
            .implode("\n", array_map(fn ($e) => "  • {$e}", $errors))
        );
    }

    public function getValidationErrors(): array
    {
        return $this->validationErrors;
    }
}
