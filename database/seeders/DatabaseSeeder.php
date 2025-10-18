<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Eloquent;
use DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Eloquent::unguard();
         $path = storage_path('app/quiz_task.sql');
         DB::unprepared(file_get_contents($path));
         $this->command->info('Database  seeded!');
    }
}
