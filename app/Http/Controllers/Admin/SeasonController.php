<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ManageSeason;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSeasonRequest;
use App\Http\Requests\UpdateSeasonRequest;
use App\Models\League;
use App\Models\Season;
use App\SeasonStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SeasonController extends Controller
{
    public function index(Request $request): Response
    {
        $leagueId = $this->selectedLeague($request);
        $statuses = array_column(SeasonStatus::cases(), 'value');
        $status = $request->query('status');
        $showDeleted = $request->user()->can('delete leagues') && $request->boolean('deleted');
        $filters = [
            'league_id' => $leagueId,
            'status' => in_array($status, $statuses, true) ? $status : '',
            'deleted' => $showDeleted ? '1' : '',
        ];

        $seasons = Season::query()
            ->whereHas('league')
            ->with('league:id,name')
            ->when($showDeleted, fn ($query) => $query->onlyTrashed())
            ->when($leagueId !== '', fn ($query) => $query->where('league_id', $leagueId))
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(15, ['id', 'league_id', 'name', 'start_date', 'end_date', 'status'])
            ->appends(array_filter($filters));

        return Inertia::render('Admin/Seasons/Index', [
            'seasons' => $seasons,
            'leagues' => League::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => $statuses,
            'filters' => $filters,
            'can' => [
                'edit' => $request->user()->can('edit leagues'),
                'delete' => $request->user()->can('delete leagues'),
            ],
            'success' => $request->session()->get('success'),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Seasons/Form', [
            'leagues' => League::query()->orderBy('name')->get(['id', 'name']),
            'leagueId' => $this->selectedLeague($request),
            'statuses' => array_column(SeasonStatus::cases(), 'value'),
            'season' => null,
        ]);
    }

    public function store(StoreSeasonRequest $request, League $league, ManageSeason $seasons): RedirectResponse
    {
        $season = $seasons->save($league, $request->validated());

        return to_route('admin.leagues.seasons.show', [$league, $season])->with('success', 'Season created.');
    }

    public function show(Request $request, League $league, Season $season): Response
    {
        return Inertia::render('Admin/Seasons/Show', [
            'league' => $league->only(['id', 'name']),
            'season' => $season,
            'canEdit' => $request->user()->can('edit leagues'),
            'success' => $request->session()->get('success'),
        ]);
    }

    public function edit(League $league, Season $season): Response
    {
        return Inertia::render('Admin/Seasons/Form', [
            'leagues' => [$league->only(['id', 'name'])],
            'leagueId' => (string) $league->id,
            'statuses' => array_column(SeasonStatus::cases(), 'value'),
            'season' => $season,
        ]);
    }

    public function update(UpdateSeasonRequest $request, League $league, Season $season, ManageSeason $seasons): RedirectResponse
    {
        $seasons->save($league, $request->validated(), $season);

        return to_route('admin.leagues.seasons.show', [$league, $season])->with('success', 'Season updated.');
    }

    public function destroy(League $league, Season $season, ManageSeason $seasons): RedirectResponse
    {
        $seasons->delete($league, $season);

        return to_route('admin.seasons.index', ['league_id' => $league->id])->with('success', 'Season deleted.');
    }

    public function restore(League $league, string $season, ManageSeason $seasons): RedirectResponse
    {
        $seasons->restore($league, $season);

        return to_route('admin.leagues.seasons.show', [$league, $season])->with('success', 'Season restored.');
    }

    private function selectedLeague(Request $request): string
    {
        $league = $request->query('league_id');

        return is_string($league) && filter_var($league, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            ? $league
            : '';
    }
}
