<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * DemoSeeder — delegasi ke DatabaseSeeder.
 *
 * File ini dipertahankan untuk kompatibilitas mundur.
 * Jalankan: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
    }
}
