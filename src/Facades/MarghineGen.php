<?php

namespace MarghineILabs\MarghineGen\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \MarghineILabs\MarghineGen\GenerationResult generate(string $schemaPath, array $options = [])
 *
 * @see \MarghineILabs\MarghineGen\MarghineGen
 */
class MarghineGen extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'marghineGen';
    }
}
