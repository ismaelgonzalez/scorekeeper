<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SeasonTeam extends Pivot
{
    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $team = Team::lockForUpdate()->findOrFail($this->team_id);

            if (! Season::whereKey($this->season_id)->where('league_id', $team->league_id)->exists()) {
                throw ValidationException::withMessages(['season_id' => 'The season must belong to the team’s league.']);
            }

            $saved = parent::save($options);

            if ($saved && $team->first_assigned_at === null) {
                $team->first_assigned_at = now();
                $team->save();
            }

            return $saved;
        }, attempts: 5);
    }
}
