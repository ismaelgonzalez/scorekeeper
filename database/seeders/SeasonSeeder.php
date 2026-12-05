<?php

namespace Database\Seeders;

use App\Actions\ManageSeason;
use App\Models\League;
use App\SeasonStatus;
use Illuminate\Database\Seeder;

class SeasonSeeder extends Seeder
{
    public function run(ManageSeason $seasons): void
    {
        $today = today()->toImmutable();

        League::query()
            ->whereDoesntHave('seasons', fn ($query) => $query->withTrashed())
            ->eachById(function (League $league) use ($seasons, $today): void {
                foreach ([
                    ['Previous Season', SeasonStatus::Completed, -90, -31],
                    ['Current Season', SeasonStatus::Active, -30, 29],
                    ['Upcoming Season', SeasonStatus::Draft, 30, 89],
                ] as [$name, $status, $startOffset, $endOffset]) {
                    $seasons->save($league, [
                        'name' => $name,
                        'status' => $status->value,
                        'start_date' => $today->addDays($startOffset)->toDateString(),
                        'end_date' => $today->addDays($endOffset)->toDateString(),
                    ]);
                }
            });
    }
}
