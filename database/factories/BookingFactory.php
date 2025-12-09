<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Models\DiningTable;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = $this->faker->dateTimeBetween('now', '+30 days');

        return [
            'user_id' => User::factory(),
            'table_id' => DiningTable::query()->inRandomOrder()->value('id') ?? DiningTable::factory(),
            'customer_name' => $this->faker->name(),
            'customer_phone' => $this->faker->numerify('3#########'),
            'number_of_people' => $this->faker->numberBetween(1, 8),
            'booking_date' => $date->format('Y-m-d'),
            'booking_time' => $this->faker->time('H:i:s'),
            'status' => $this->faker->randomElement(['pending', 'confirmed', 'cancelled']),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    // Estado pendiente
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    // Estado confirmado
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'confirmed',
        ]);
    }

    // Para hoy
    public function today(): static
    {
        return $this->state(fn () => [
            'booking_date' => Carbon::today()->format('Y-m-d'),
        ]);
    }

    // Para mañana
    public function tomorrow(): static
    {
        return $this->state(fn () => [
            'booking_date' => Carbon::tomorrow()->format('Y-m-d'),
        ]);
    }
}
