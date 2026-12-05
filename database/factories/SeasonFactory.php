<?php

namespace Database\Factories;

use App\Models\League;
use App\Models\Season;
use App\SeasonStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Season>
 */
class SeasonFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true).' Season';
        $start = today()->addMonth();

        return [
            'league_id' => League::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addWeeks(8)->toDateString(),
            'status' => SeasonStatus::Draft,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => SeasonStatus::Draft]);
    }

    public function active(): static
    {
        return $this->state(['status' => SeasonStatus::Active]);
    }

    public function completed(): static
    {
        return $this->state(['status' => SeasonStatus::Completed]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => SeasonStatus::Cancelled]);
    }
}
