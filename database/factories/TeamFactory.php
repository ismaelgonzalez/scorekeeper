<?php

namespace Database\Factories;

use App\Models\League;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true).' Team';

        return [
            'league_id' => League::factory(),
            'name' => $name,
            'description' => fake()->paragraph(),
        ];
    }
}
