<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Watchlist;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Watchlist> */
class WatchlistFactory extends Factory
{
    public function definition(): array
    {
        return [
            'users_id_user' => User::factory()->buyer(),
            'kriteria' => ['wilayah' => fake()->city()],
            'aktif' => true,
        ];
    }
}
