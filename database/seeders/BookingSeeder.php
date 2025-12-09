<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Booking;
use App\Models\User;
use App\Models\DiningTable;
use Illuminate\Support\Facades\Hash;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        // Crear/obtener un usuario regular para asociar reservas
        $user = User::firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Usuario Demo',
                'password' => Hash::make('password123'),
                'role' => 'user',
            ]
        );

        // Limpiar datos existentes
        Booking::truncate();

        $tables = DiningTable::all();
        if ($tables->count() < 1) {
            $tables = collect(range(1, 15))->map(fn ($n) => DiningTable::create(['number' => $n]));
        }

        // Crear 5 reservas para hoy (3 confirmadas, 2 pendientes)
        Booking::factory()
            ->for($user)
            ->state(fn () => ['table_id' => $tables->firstWhere('number', 1)?->id ?? $tables->first()->id])
            ->count(3)
            ->today()
            ->confirmed()
            ->create();

        Booking::factory()
            ->for($user)
            ->state(fn () => ['table_id' => $tables->firstWhere('number', 2)?->id ?? $tables->first()->id])
            ->count(2)
            ->today()
            ->pending()
            ->create();

        // Crear 3 reservas para mañana
        Booking::factory()
            ->for($user)
            ->state(fn () => ['table_id' => $tables->firstWhere('number', 3)?->id ?? $tables->first()->id])
            ->count(3)
            ->tomorrow()
            ->confirmed()
            ->create();

        // Crear 10 reservas aleatorias para los próximos 30 días
        Booking::factory()
            ->for($user)
            ->count(10)
            ->create();

        // Crear algunas reservas específicas
        Booking::create([
            'table_id' => $tables->firstWhere('number', 4)?->id ?? $tables->first()->id,
            'user_id' => $user->id,
            'customer_name' => 'Juan Pérez',
            'customer_phone' => '3001234567',
            'number_of_people' => 4,
            'booking_date' => now()->addDays(1)->format('Y-m-d'),
            'booking_time' => '19:00:00',
            'status' => 'confirmed',
        ]);

        Booking::create([
            'table_id' => $tables->firstWhere('number', 5)?->id ?? $tables->first()->id,
            'user_id' => $user->id,
            'customer_name' => 'María González',
            'customer_phone' => '3109876543',
            'number_of_people' => 2,
            'booking_date' => now()->addDays(2)->format('Y-m-d'),
            'booking_time' => '20:30:00',
            'status' => 'pending',
        ]);

        Booking::create([
            'table_id' => $tables->firstWhere('number', 6)?->id ?? $tables->first()->id,
            'user_id' => $user->id,
            'customer_name' => 'Carlos Rodríguez',
            'customer_phone' => '3156789012',
            'number_of_people' => 6,
            'booking_date' => now()->format('Y-m-d'),
            'booking_time' => '18:00:00',
            'status' => 'confirmed',
        ]);
    }
}