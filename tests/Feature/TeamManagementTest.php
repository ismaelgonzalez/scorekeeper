<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TeamSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function signInAs(string $role = 'League Admin'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    #[TestWith(['Super Admin'])]
    #[TestWith(['League Admin'])]
    public function test_admins_can_create_edit_and_move_unassigned_teams(string $role): void
    {
        $this->signInAs($role);
        $league = League::factory()->create();
        $this->get(route('admin.teams.create'))->assertInertia(fn (Assert $page) => $page->component('Admin/Teams/Form')->where('team', null));
        $this->post(route('admin.teams.store'), ['name' => 'Red Sox', 'league_id' => $league->id, 'slug' => 'ignored'])
            ->assertRedirect(route('admin.teams.index'))->assertSessionHas('success', 'Team created.');
        $team = $league->teams()->sole();
        $this->assertTrue($team->league->is($league));
        $this->assertSame('red-sox', $team->slug);
        $this->get(route('admin.teams.edit', $team))->assertInertia(fn (Assert $page) => $page->where('leagueLocked', false));
        $this->patch(route('admin.teams.update', $team), ['name' => 'Foxes', 'description' => 'Our team', 'league_id' => (string) $league->id])
            ->assertRedirect(route('admin.teams.index'));
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Foxes', 'description' => 'Our team', 'slug' => 'red-sox']);
        $other = Team::factory()->create(['name' => 'Foxes']);
        $this->patch(route('admin.teams.update', $team), ['name' => 'Foxes', 'league_id' => $other->league_id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'league_id' => $other->league_id, 'slug' => 'foxes-2']);
    }

    public function test_guest_and_read_only_access(): void
    {
        $this->get(route('admin.teams.index'))->assertRedirect(route('login'));
        $user = $this->signInAs('Scorekeeper');
        $team = Team::factory()->create();
        $this->get(route('admin.teams.index'))->assertForbidden();
        $user->givePermissionTo('view teams');
        $this->get(route('admin.teams.index'))->assertInertia(fn (Assert $page) => $page->where('can', ['create' => false, 'edit' => false, 'delete' => false]));
        $this->get(route('admin.teams.create'))->assertForbidden();
        $this->post(route('admin.teams.store'))->assertForbidden();
        $this->get(route('admin.teams.edit', $team))->assertForbidden();
        $this->patch(route('admin.teams.update', $team))->assertForbidden();
        $this->delete(route('admin.teams.destroy', $team))->assertForbidden();
        $this->assertNotSoftDeleted($team);
    }

    public function test_create_and_update_require_a_valid_name_and_existing_league(): void
    {
        $this->signInAs();
        $team = Team::factory()->create();
        $deleted = League::factory()->create();
        $deleted->delete();
        foreach ([
            [[], ['league_id', 'name']],
            [['name' => str_repeat('x', 256), 'league_id' => 99999, 'description' => str_repeat('a', 16001)], ['name', 'league_id', 'description']],
            [['name' => 'New', 'league_id' => $deleted->id], ['league_id']],
        ] as [$input,$errors]) {
            $this->post(route('admin.teams.store'), $input)->assertSessionHasErrors($errors);
            $this->patch(route('admin.teams.update', $team), $input)->assertSessionHasErrors($errors);
        }
        $this->assertDatabaseCount('teams', 1);
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'league_id' => $team->league_id]);
    }

    public function test_slug_collisions_include_deleted_teams_only_in_the_same_league(): void
    {
        $this->signInAs();
        $first = Team::factory()->create(['name' => 'Blue Jays']);
        $first->delete();
        foreach (['blue-jays-2', 'blue-jays-3'] as $slug) {
            $this->post(route('admin.teams.store'), ['league_id' => $first->league_id, 'name' => 'Blue Jays'])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('teams', ['league_id' => $first->league_id, 'slug' => $slug]);
        }
        $this->assertSame('blue-jays', Team::factory()->create(['name' => 'Blue Jays'])->slug);
    }

    public function test_name_and_league_filters_survive_pagination(): void
    {
        $this->signInAs();
        $league = League::factory()->create();
        Team::factory(16)->for($league)->create(['name' => 'Green Falcons']);
        Team::factory()->for($league)->create(['name' => 'Foxes']);
        Team::factory()->create(['name' => 'Green Falcons']);
        $this->get(route('admin.teams.index', ['league_id' => $league->id, 'search' => 'Falcon']))
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Teams/Index')
                ->where('teams.total', 16)->has('teams.data', 15)->where('teams.data.0.league.name', $league->name)
                ->where('teams.next_page_url', fn (string $url): bool => str_contains($url, 'search=Falcon') && str_contains($url, 'league_id='.$league->id)));
    }

    public function test_deleting_a_team_preserves_multiple_seasons_and_pivot_timestamps(): void
    {
        $this->signInAs();
        $team = Team::factory()->create();
        [$first,$second] = Season::factory(2)->for($team->league)->create();
        $team->seasons()->attach($first);
        $second->teams()->attach($team);
        $this->assertCount(2, $team->seasons);
        $participant = $first->teams()->sole();
        $this->assertTrue($participant->is($team));
        $this->assertNotNull($participant->pivot->created_at);
        $this->assertNotNull($participant->pivot->updated_at);
        $this->delete(route('admin.teams.destroy', $team))->assertRedirect(route('admin.teams.index'));
        $this->assertSoftDeleted($team);
        $this->assertDatabaseCount('season_team', 2);
        $this->assertTrue($first->teams()->withTrashed()->sole()->is($team));
        $this->get(route('admin.teams.edit', $team))->assertNotFound();
    }

    public function test_league_stays_locked_even_after_detaching_the_last_season(): void
    {
        $this->signInAs();
        $team = Team::factory()->create();
        $season = Season::factory()->for($team->league)->create();
        $season->teams()->attach($team);
        $input = ['league_id' => League::factory()->create()->id, 'name' => 'Moved'];
        $this->get(route('admin.teams.edit', $team))->assertInertia(fn (Assert $page) => $page->where('leagueLocked', true));
        $this->patch(route('admin.teams.update', $team), $input)->assertSessionHasErrors('league_id');
        $season->teams()->detach($team);
        $this->assertDatabaseCount('season_team', 0);
        $this->patch(route('admin.teams.update', $team), $input)->assertSessionHasErrors('league_id');
        $this->patch(route('admin.teams.update', $team), ['name' => 'Renamed', 'league_id' => (string) $team->league_id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'league_id' => $team->league_id, 'name' => 'Renamed']);
    }

    public function test_duplicate_participation_is_rejected(): void
    {
        $team = Team::factory()->create();
        $season = Season::factory()->for($team->league)->create();
        $season->teams()->attach($team);
        $this->expectException(UniqueConstraintViolationException::class);
        $team->seasons()->attach($season);
    }

    public function test_cross_league_participation_is_rejected(): void
    {
        $team = Team::factory()->create();
        $season = Season::factory()->create();
        $this->expectException(ValidationException::class);
        $season->teams()->attach($team);
    }

    public function test_a_league_with_teams_cannot_be_deleted(): void
    {
        $this->signInAs();
        $team = Team::factory()->create();
        $this->delete(route('admin.leagues.destroy', $team->league))->assertSessionHasErrors('league');
        $this->assertNotSoftDeleted($team->league);
    }

    public function test_sample_teams_are_repeatable_and_preserve_existing_leagues(): void
    {
        $existing = Team::factory()->create();
        $deleted = Team::factory()->create();
        $deleted->delete();
        $empty = League::factory()->create();

        $this->seed(DatabaseSeeder::class);
        $this->seed(TeamSeeder::class);

        $this->assertSame(4, $empty->teams()->count());
        $teams = Team::withTrashed()->get();
        $this->assertSame($teams->count(), $teams->pluck('name')->unique()->count());
        foreach ($empty->teams as $team) {
            $this->assertSame(Str::slug($team->name), $team->slug);
        }

        $this->assertTrue($existing->league->teams()->sole()->is($existing));
        $this->assertTrue($deleted->league->teams()->withTrashed()->sole()->is($deleted));
        $this->assertSoftDeleted($deleted);
        $this->assertDatabaseCount('season_team', 0);
    }
}
