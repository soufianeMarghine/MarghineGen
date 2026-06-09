<?php

namespace MarghineILabs\MarghineGen\Tests;

use MarghineILabs\MarghineGen\MarghineGenServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [MarghineGenServiceProvider::class];
    }
}
