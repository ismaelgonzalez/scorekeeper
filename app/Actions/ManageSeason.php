<?php

namespace App\Actions;

use App\Models\League;
use App\Models\Season;
use App\SeasonStatus;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageSeason
{
    /**
     * @param  array{name: string, start_date: string, end_date: string, description?: ?string, status?: string}  $attributes
     */
    public function save(League $league, array $attributes, ?Season $season = null): Season
    {
        return $this->withinLeague($league, function (League $league) use ($attributes, $season): Season {
            $season = $season
                ? $league->seasons()->findOrFail($season->id)
                : $league->seasons()->make();

            $season->fill($attributes);
            $this->validateSchedule($league, $season);

            if (! $season->exists) {
                $base = Str::slug($season->name) ?: 'season';

                for ($number = 1; ; $number++) {
                    $suffix = $number === 1 ? '' : '-'.$number;
                    $slug = rtrim(substr($base, 0, 255 - strlen($suffix)), '-').$suffix;

                    if (! $league->seasons()->withTrashed()->where('slug', $slug)->exists()) {
                        $season->slug = $slug;
                        break;
                    }
                }
            }

            $season->save();

            return $season;
        });
    }

    public function restore(League $league, string $seasonId): void
    {
        $this->withinLeague($league, function (League $league) use ($seasonId): void {
            $season = $league->seasons()->onlyTrashed()->findOrFail($seasonId);

            $this->validateSchedule($league, $season);
            $season->restore();
        });
    }

    public function delete(League $league, Season $season): void
    {
        $this->withinLeague($league, function (League $league) use ($season): void {
            $league->seasons()->findOrFail($season->id)->delete();
        });
    }

    public function deleteLeague(League $league): void
    {
        $this->withinLeague($league, function (League $league): void {
            if ($league->seasons()->exists()) {
                throw ValidationException::withMessages([
                    'league' => 'Delete this league’s seasons before deleting the league.',
                ]);
            }

            if ($league->teams()->exists()) {
                throw ValidationException::withMessages([
                    'league' => 'Delete this league’s teams before deleting the league.',
                ]);
            }

            $league->delete();
        });
    }

    /**
     * @template TResult
     *
     * @param  Closure(League): TResult  $operation
     * @return TResult
     */
    private function withinLeague(League $league, Closure $operation): mixed
    {
        return DB::transaction(function () use ($league, $operation): mixed {
            $parent = League::query()->whereKey($league->id);

            // SQLite has no row locks. Acquire its write lock before reading the schedule.
            if (DB::getDriverName() === 'sqlite') {
                $parent->toBase()->update(['id' => DB::raw('id')]);
            }

            return $operation($parent->lockForUpdate()->firstOrFail());
        }, attempts: 5);
    }

    private function validateSchedule(League $league, Season $season): void
    {
        $others = $league->seasons()->when($season->exists, fn ($query) => $query->whereKeyNot($season->id));
        $errors = [];

        if ($season->status === SeasonStatus::Active && (clone $others)->where('status', SeasonStatus::Active)->exists()) {
            $errors['status'] = 'This league already has an active season. Change its status before activating another season.';
        }

        if ($season->status !== SeasonStatus::Cancelled && $others
            ->where('status', '!=', SeasonStatus::Cancelled)
            ->whereDate('start_date', '<=', $season->end_date)
            ->whereDate('end_date', '>=', $season->start_date)
            ->exists()) {
            $errors['start_date'] = 'These dates overlap another season in this league.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
