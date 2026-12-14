<?php

namespace App\Models;

use App\SeasonStatus;
use Database\Factories\LeagueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class League extends Model
{
    /** @use HasFactory<LeagueFactory> */
    use HasFactory, SoftDeletes;

    public const array STATUSES = ['draft', 'active', 'completed', 'cancelled'];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class);
    }

    public function activeSeason(): HasOne
    {
        return $this->hasOne(Season::class)->where('status', SeasonStatus::Active);
    }
}
