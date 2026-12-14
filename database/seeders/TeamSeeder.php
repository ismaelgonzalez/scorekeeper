<?php

namespace Database\Seeders;

use App\Models\League;
use App\Models\Team;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TeamSeeder extends Seeder
{
    public function run(): void
    {
        $usedNames = array_fill_keys(Team::withTrashed()->pluck('name')->all(), true);
        $mascots = [
            'Hawks', 'Roadrunners', 'Sidewinders', 'Coyotes', 'Jaguars',
            'Falcons', 'Bisons', 'Wolves', 'Scorpions', 'Mustangs',
            'Barracudas', 'Bobcats', 'Panthers', 'Ravens', 'Tigers',
            'Eagles', 'Bulls', 'Sharks', 'Bears', 'Stallions',
        ];

        League::query()
            ->whereDoesntHave('teams', fn ($query) => $query->withTrashed())
            ->eachById(function (League $league) use (&$usedNames, $mascots): void {
                for ($number = 1; $number <= 4; $number++) {
                    do {
                        $name = fake()->city().' '.fake()->randomElement($mascots);
                    } while (isset($usedNames[$name]));

                    $usedNames[$name] = true;
                    Team::factory()->for($league)->create([
                        'name' => $name,
                        'slug' => Str::slug($name),
                    ]);
                }
            });
    }
}
