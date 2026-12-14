<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ManageTeam;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeamRequest;
use App\Http\Requests\UpdateTeamRequest;
use App\Models\League;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->query('search');
        $search = is_string($search) ? Str::limit(trim($search), 255, '') : '';
        $leagueId = $this->selectedLeague($request);
        $filters = ['search' => $search, 'league_id' => $leagueId];

        $teams = Team::query()
            ->with('league:id,name')
            ->when($search !== '', fn ($query) => $query->whereLike('name', '%'.$search.'%'))
            ->when($leagueId !== '', fn ($query) => $query->where('league_id', $leagueId))
            ->latest()
            ->orderByDesc('id')
            ->paginate(15, ['id', 'name', 'league_id'])
            ->appends(array_filter($filters, fn (string $value): bool => $value !== ''));

        return Inertia::render('Admin/Teams/Index', [
            'teams' => $teams,
            'filters' => $filters,
            'leagues' => League::query()->orderBy('name')->get(['id', 'name']),
            'can' => [
                'create' => $request->user()->can('create teams'),
                'edit' => $request->user()->can('edit teams'),
                'delete' => $request->user()->can('delete teams'),
            ],
            'success' => $request->session()->get('success'),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Teams/Form', [
            'leagues' => League::query()->orderBy('name')->get(['id', 'name']),
            'team' => null,
            'leagueId' => $this->selectedLeague($request),
            'leagueLocked' => false,
        ]);
    }

    public function store(StoreTeamRequest $request, ManageTeam $teams): RedirectResponse
    {
        $teams->save($request->validated());

        return to_route('admin.teams.index')->with('success', 'Team created.');
    }

    public function edit(Team $team): Response
    {
        return Inertia::render('Admin/Teams/Form', [
            'leagues' => League::query()->orderBy('name')->get(['id', 'name']),
            'team' => $team->only(['id', 'name', 'description']),
            'leagueId' => (string) $team->league_id,
            'leagueLocked' => $team->first_assigned_at !== null,
        ]);
    }

    public function update(UpdateTeamRequest $request, Team $team, ManageTeam $teams): RedirectResponse
    {
        $teams->save($request->validated(), $team);

        return to_route('admin.teams.index')->with('success', 'Team updated.');
    }

    public function destroy(Team $team): RedirectResponse
    {
        $team->delete();

        return to_route('admin.teams.index')->with('success', 'Team deleted.');
    }

    private function selectedLeague(Request $request): string
    {
        $league = $request->query('league_id');

        return is_string($league) && filter_var($league, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            ? $league
            : '';
    }
}
