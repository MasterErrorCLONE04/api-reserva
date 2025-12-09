<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DiningTable;

class DiningTableSeeder extends Seeder
{
    public function run(): void
    {
        // No truncamos porque hay FK con bookings; solo aseguramos 15 mesas
        $existing = DiningTable::pluck('number')->all();

        for ($i = 1; $i <= 15; $i++) {
            if (!in_array($i, $existing, true)) {
                DiningTable::create(['number' => $i]);
            }
        }
    }
}

