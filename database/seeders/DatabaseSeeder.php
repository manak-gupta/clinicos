<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // One transaction: ~1,000 inserts commit (and fsync) once instead of a thousand times.
        DB::transaction(fn () => $this->call(DemoSeeder::class));
    }
}
