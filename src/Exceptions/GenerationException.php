<?php

namespace MarghineILabs\MarghineGen\Exceptions;

use RuntimeException;

class GenerationException extends RuntimeException
{
    public function __construct(string $generator, string $module, string $reason)
    {
        parent::__construct(
            "MarghineGen [{$generator}] failed while generating [{$module}]: {$reason}"
        );
    }
}
