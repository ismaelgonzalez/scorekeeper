<?php

namespace App\Actions;

use App\Models\League;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

class ManageTeam
{
    /**
     * @param  array{league_id: int|string, name: string, description?: ?string}  $attributes
     */
    public function save(array $attributes, ?Team $team = null): void
    {
        DB::transaction(function () use ($attributes, $team): void {
            $league = League::whereKey($attributes['league_id']);
            if (DB::getDriverName() === 'sqlite') {
                $league->toBase()->update(['id' => DB::raw('id')]);
            }

            $league->lockForUpdate()->firstOrFail();
            $current = $team ? Team::lockForUpdate()->findOrFail($team->id) : new Team;
            $current->fill($attributes)->save();
        }, attempts: 5);
    }
}
