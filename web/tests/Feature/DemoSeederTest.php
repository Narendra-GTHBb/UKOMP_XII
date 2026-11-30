<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_skipped_in_production(): void
    {
        $this->app['env'] = 'production';

        // Panggil seeder langsung agar tidak memicu konfirmasi interaktif db:seed.
        (new DatabaseSeeder)->run();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('trip_packages', 0);
        $this->assertDatabaseCount('categories', 0);
    }
}
