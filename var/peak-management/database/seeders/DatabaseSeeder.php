<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionsSeeder::class);

        // <marghinegen-preserve:database-seeder-run>
        // Add custom seeder registrations here. This block is preserved on --force regeneration.
        // </marghinegen-preserve:database-seeder-run>
    }
}