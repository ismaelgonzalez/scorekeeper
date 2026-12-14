<?php

namespace App\Models;

use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['league_id', 'name', 'description'];

    protected static function booted(): void
    {
        static::saving(function (Team $team): void {
            if ($team->exists && ! $team->isDirty('league_id')) {
                return;
            }

            if ($team->exists && static::whereKey($team->id)->whereNotNull('first_assigned_at')->exists()) {
                throw ValidationException::withMessages(['league_id' => 'A team cannot change leagues after joining a season.']);
            }

            $league = League::find($team->league_id);
            if (! $league) {
                throw ValidationException::withMessages(['league_id' => 'Select an existing league.']);
            }

            $base = Str::slug($team->name) ?: 'team';
            for ($number = 1; ; $number++) {
                $suffix = $number === 1 ? '' : '-'.$number;
                $slug = rtrim(substr($base, 0, 255 - strlen($suffix)), '-').$suffix;

                if (! $league->teams()->withTrashed()->where('slug', $slug)->exists()) {
                    $team->slug = $slug;
                    break;
                }
            }
        });
    }

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class);
    }

    public function seasons(): BelongsToMany
    {
        return $this->belongsToMany(Season::class)->using(SeasonTeam::class)->withTimestamps();
    }
}
