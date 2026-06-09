<?php

namespace MarghineILabs\MarghineGen\Console\Commands;

use Illuminate\Console\Command;

/**
 * php artisan marghineGen:stubs
 * Publish stubs to the project for customization.
 */
class PublishStubsCommand extends Command
{
    protected $signature = 'marghineGen:stubs';

    protected $description = 'Publish MarghineGen stub templates to stubs/marghineGen/ for customization';

    public function handle(): int
    {
        $this->callSilently('vendor:publish', [
            '--tag' => 'marghineGen-stubs',
            '--force' => $this->confirm('Overwrite existing stubs?', false),
        ]);

        $this->line("\n  <fg=green>✓</> Stubs published to <comment>stubs/marghineGen/</comment>");
        $this->line("  Customize them — MarghineGen will use your versions automatically.\n");

        return self::SUCCESS;
    }
}
