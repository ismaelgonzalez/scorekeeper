<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\Season;
use App\Models\User;
use App\SeasonStatus;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SeasonSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SeasonManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_an_admin_can_create_view_and_update_a_season(): void
    {
        $this->signInAs('League Admin');
        $league = League::factory()->create();
        $otherLeague = League::factory()->create();

        $this->get(route('admin.seasons.create', ['league_id' => $league->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Seasons/Form')
                ->where('leagueId', (string) $league->id));

        $response = $this->post(route('admin.leagues.seasons.store', $league), $this->seasonInput([
            'slug' => 'supplied-slug',
            'league_id' => $otherLeague->id,
        ]));

        $season = $league->seasons()->sole();
        $show = route('admin.leagues.seasons.show', [$league, $season]);
        $response->assertRedirect($show)->assertSessionHas('success', 'Season created.');
        $this->assertSame('spring-softball', $season->slug);
        $this->assertNull($season->description);
        $this->assertSame(SeasonStatus::Draft, $season->status);
        $this->assertSame('2027-04-01', $season->start_date->toDateString());
        $this->assertTrue($season->league->is($league));
        $this->assertNull($league->activeSeason);

        $this->get($show)->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Seasons/Show')
            ->where('league.id', $league->id)
            ->where('season.start_date', '2027-04-01')
            ->where('season.status', 'draft'));

        $this->get(route('admin.leagues.seasons.edit', [$league, $season]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Seasons/Form')
                ->where('season.id', $season->id));

        $this->patch(route('admin.leagues.seasons.update', [$league, $season]), $this->seasonInput([
            'name' => 'Renamed Season',
            'description' => 'Updated description',
            'status' => 'active',
            'slug' => 'different-slug',
            'league_id' => $otherLeague->id,
        ]))->assertRedirect($show)->assertSessionHas('success', 'Season updated.');

        $this->assertDatabaseHas('seasons', [
            'id' => $season->id,
            'league_id' => $league->id,
            'name' => 'Renamed Season',
            'description' => 'Updated description',
            'slug' => 'spring-softball',
            'status' => 'active',
        ]);
        $this->assertTrue($league->fresh()->activeSeason->is($season));

        $this->patch(route('admin.leagues.seasons.update', [$league, $season]), $this->seasonInput(['status' => 'active']))
            ->assertRedirect($show);
    }

    public function test_create_and_update_validate_required_fields_dates_and_status(): void
    {
        $this->signInAs('League Admin');
        $season = Season::factory()->create();
        $store = route('admin.leagues.seasons.store', $season->league);
        $update = route('admin.leagues.seasons.update', [$season->league, $season]);

        $this->post($store)->assertSessionHasErrors(['name', 'start_date', 'end_date']);
        $this->patch($update)->assertSessionHasErrors(['name', 'start_date', 'end_date', 'status']);

        $backwards = $this->seasonInput(['end_date' => '2027-03-31', 'status' => 'paused']);
        $this->post($store, $backwards)->assertSessionHasErrors(['end_date', 'status']);
        $this->patch($update, $backwards)->assertSessionHasErrors(['end_date', 'status']);
        $this->post($store, $this->seasonInput(['start_date' => '2027-02-30']))->assertSessionHasErrors('start_date');

        $this->assertDatabaseCount('seasons', 1);
    }

    public function test_dates_may_not_overlap_in_a_league_but_can_be_adjacent_or_match_another_league(): void
    {
        $this->signInAs('League Admin');
        $league = League::factory()->create();
        $otherLeague = League::factory()->create();
        $store = route('admin.leagues.seasons.store', $league);

        $this->post($store, $this->seasonInput())->assertSessionHasNoErrors();
        $this->post($store, $this->seasonInput(['start_date' => '2027-04-30', 'end_date' => '2027-05-20']))
            ->assertSessionHasErrors('start_date');
        $this->post(route('admin.leagues.seasons.store', $otherLeague), $this->seasonInput())->assertSessionHasNoErrors();
        $this->post($store, $this->seasonInput(['start_date' => '2027-05-01', 'end_date' => '2027-05-01']))
            ->assertSessionHasNoErrors();
        $this->post($store, $this->seasonInput(['start_date' => '2027-07-01', 'end_date' => '2027-07-31']))
            ->assertSessionHasNoErrors();

        $adjacent = $league->seasons()->where('slug', 'spring-softball-2')->sole();
        $this->patch(route('admin.leagues.seasons.update', [$league, $adjacent]), $this->seasonInput(['status' => 'draft']))
            ->assertSessionHasErrors('start_date');

        $this->assertSame(3, $league->seasons()->count());
        $this->assertSame(1, $otherLeague->seasons()->count());
    }

    public function test_cancelled_seasons_can_share_dates_and_activating_them_rechecks_dates(): void
    {
        $this->signInAs('League Admin');
        $league = League::factory()->create();
        $store = route('admin.leagues.seasons.store', $league);

        $this->post($store, $this->seasonInput(['name' => 'Cancelled Season', 'status' => 'cancelled']))
            ->assertSessionHasNoErrors();
        $cancelled = $league->seasons()->sole();
        $this->post($store, $this->seasonInput())->assertSessionHasNoErrors();
        $this->post($store, $this->seasonInput(['status' => 'cancelled']))->assertSessionHasNoErrors();

        $this->patch(route('admin.leagues.seasons.update', [$league, $cancelled]), $this->seasonInput(['status' => 'active']))
            ->assertSessionHasErrors('start_date');
        $this->assertSame(SeasonStatus::Cancelled, $cancelled->refresh()->status);
    }

    public function test_generated_slugs_reserve_deleted_names_only_within_their_league(): void
    {
        $this->signInAs('League Admin');
        $deleted = Season::factory()->create(['slug' => 'spring-softball']);
        $deleted->delete();
        $league = $deleted->league;
        $otherLeague = League::factory()->create();
        $store = route('admin.leagues.seasons.store', $league);

        $this->post($store, $this->seasonInput())->assertSessionHasNoErrors();
        $this->post($store, $this->seasonInput(['status' => 'cancelled']))->assertSessionHasNoErrors();
        $this->post(route('admin.leagues.seasons.store', $otherLeague), $this->seasonInput())->assertSessionHasNoErrors();

        $this->assertSame(['spring-softball-2', 'spring-softball-3'], $league->seasons()->orderBy('id')->pluck('slug')->all());
        $this->assertSame('spring-softball', $otherLeague->seasons()->sole()->slug);
    }

    public function test_only_one_active_season_is_allowed_per_league(): void
    {
        $this->signInAs('League Admin');
        $league = League::factory()->create();
        $otherLeague = League::factory()->create();
        $store = route('admin.leagues.seasons.store', $league);
        $first = $this->seasonInput(['status' => 'active']);
        $later = $this->seasonInput(['start_date' => '2027-07-01', 'end_date' => '2027-07-31']);

        $this->post($store, $first)->assertSessionHasNoErrors();
        $this->post($store, [...$later, 'status' => 'active'])->assertSessionHasErrors('status');
        $this->post($store, $later)->assertSessionHasNoErrors();
        $this->post(route('admin.leagues.seasons.store', $otherLeague), $first)->assertSessionHasNoErrors();

        $draft = $league->seasons()->where('status', SeasonStatus::Draft)->sole();
        $this->patch(route('admin.leagues.seasons.update', [$league, $draft]), [...$later, 'status' => 'active'])
            ->assertSessionHasErrors('status');

        $this->assertSame(SeasonStatus::Draft, $draft->refresh()->status);
        $this->assertSame(2, Season::where('status', SeasonStatus::Active)->count());
    }

    public function test_deleted_seasons_can_be_listed_and_restored(): void
    {
        $this->signInAs('League Admin');
        $season = Season::factory()->active()->create();
        $league = $season->league;
        $index = route('admin.seasons.index', ['league_id' => $league->id]);
        $show = route('admin.leagues.seasons.show', [$league, $season]);

        $this->delete(route('admin.leagues.seasons.destroy', [$league, $season]))
            ->assertRedirect($index)->assertSessionHas('success', 'Season deleted.');
        $this->assertSoftDeleted($season);
        $this->assertNull($league->activeSeason);
        $this->get($show)->assertNotFound();
        $this->get($index)->assertInertia(fn (Assert $page) => $page->has('seasons.data', 0));
        $this->get(route('admin.seasons.index', ['deleted' => 1]))
            ->assertInertia(fn (Assert $page) => $page->where('seasons.data.0.id', $season->id));

        $this->patch(route('admin.leagues.seasons.restore', [$league, $season]))
            ->assertRedirect($show)->assertSessionHas('success', 'Season restored.');
        $this->assertNotSoftDeleted($season);
        $this->assertTrue($league->fresh()->activeSeason->is($season));
    }

    #[TestWith(['draft', '2027-04-30', '2027-05-01', 'start_date'])]
    #[TestWith(['active', '2027-07-01', '2027-07-31', 'status'])]
    public function test_restoration_revalidates_schedule_constraints(string $newStatus, string $start, string $end, string $error): void
    {
        $this->signInAs('League Admin');
        $season = Season::factory()->active()->create([
            'start_date' => '2027-04-01',
            'end_date' => '2027-04-30',
        ]);
        $league = $season->league;
        $season->delete();

        $this->post(route('admin.leagues.seasons.store', $league), $this->seasonInput([
            'status' => $newStatus,
            'start_date' => $start,
            'end_date' => $end,
        ]))->assertSessionHasNoErrors();

        $this->patch(route('admin.leagues.seasons.restore', [$league, $season]))->assertSessionHasErrors($error);
        $this->assertSoftDeleted($season);
    }

    public function test_season_listing_can_filter_by_league_and_status(): void
    {
        $this->signInAs('Super Admin');
        $completed = Season::factory()->completed()->create();
        Season::factory()->for($completed->league)->draft()->create();
        Season::factory()->completed()->create();

        $this->get(route('admin.seasons.index', ['league_id' => $completed->league_id, 'status' => 'completed']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Seasons/Index')
                ->has('seasons.data', 1)
                ->where('seasons.data.0.id', $completed->id)
                ->where('seasons.data.0.league.name', $completed->league->name)
                ->where('filters.status', 'completed'));
    }

    public function test_season_access_respects_existing_league_permissions(): void
    {
        $season = Season::factory()->create();
        $league = $season->league;
        $index = route('admin.seasons.index');
        $show = route('admin.leagues.seasons.show', [$league, $season]);

        $this->get($index)->assertRedirect(route('login'));
        $user = $this->signInAs('Scorekeeper');
        $this->get($index)->assertForbidden();
        $this->get($show)->assertForbidden();

        $user->givePermissionTo('view leagues');
        $this->get($index)->assertOk();
        $this->get($show)->assertOk();
        $this->get(route('admin.seasons.create'))->assertForbidden();
        $this->post(route('admin.leagues.seasons.store', $league))->assertForbidden();
        $this->get(route('admin.leagues.seasons.edit', [$league, $season]))->assertForbidden();
        $this->patch(route('admin.leagues.seasons.update', [$league, $season]))->assertForbidden();
        $this->delete(route('admin.leagues.seasons.destroy', [$league, $season]))->assertForbidden();

        $season->delete();
        $this->get(route('admin.seasons.index', ['deleted' => 1]))
            ->assertInertia(fn (Assert $page) => $page->has('seasons.data', 0));
        $this->patch(route('admin.leagues.seasons.restore', [$league, $season]))->assertForbidden();
    }

    public function test_cross_league_routes_cannot_access_a_season(): void
    {
        $this->signInAs('Super Admin');
        $season = Season::factory()->create();
        $otherLeague = League::factory()->create();
        $parameters = [$otherLeague, $season];

        $this->get(route('admin.leagues.seasons.show', $parameters))->assertNotFound();
        $this->get(route('admin.leagues.seasons.edit', $parameters))->assertNotFound();
        $this->patch(route('admin.leagues.seasons.update', $parameters), $this->seasonInput())->assertNotFound();
        $this->delete(route('admin.leagues.seasons.destroy', $parameters))->assertNotFound();
        $this->assertNotSoftDeleted($season);

        $season->delete();
        $this->patch(route('admin.leagues.seasons.restore', $parameters))->assertNotFound();
        $this->assertSoftDeleted($season);
    }

    public function test_a_league_cannot_be_deleted_while_it_has_seasons_in_use(): void
    {
        $this->signInAs('League Admin');
        $season = Season::factory()->create();
        $league = $season->league;
        $destroy = route('admin.leagues.destroy', $league);

        $this->delete($destroy)->assertSessionHasErrors('league');
        $this->assertNotSoftDeleted($league);

        $this->delete(route('admin.leagues.seasons.destroy', [$league, $season]))->assertRedirect();
        $this->delete($destroy)->assertRedirect(route('admin.leagues.index'));
        $this->assertSoftDeleted($league);
    }

    public function test_a_missing_or_deleted_parent_cannot_be_used(): void
    {
        $this->signInAs('League Admin');
        $season = Season::factory()->create();
        $league = $season->league;
        $league->delete();

        $this->post(route('admin.leagues.seasons.store', $league), $this->seasonInput())->assertNotFound();
        $this->post(route('admin.leagues.seasons.store', $league->id + 1), $this->seasonInput())->assertNotFound();
        $this->get(route('admin.leagues.seasons.show', [$league, $season]))->assertNotFound();
        $this->get(route('admin.seasons.index'))->assertInertia(fn (Assert $page) => $page
            ->has('seasons.data', 0)
            ->has('leagues', 0));

        $season->delete();
        $this->patch(route('admin.leagues.seasons.restore', [$league, $season]))->assertNotFound();

        $this->expectException(QueryException::class);
        $league->forceDelete();
    }

    public function test_sample_seasons_are_repeatable_for_a_league(): void
    {
        $league = League::factory()->create();

        $this->seed(SeasonSeeder::class);
        $this->seed(SeasonSeeder::class);

        $seasons = $league->seasons()->orderBy('start_date')->get();
        $this->assertSame([SeasonStatus::Completed, SeasonStatus::Active, SeasonStatus::Draft], $seasons->pluck('status')->all());
        $this->assertTrue($seasons[0]->end_date->lt($seasons[1]->start_date));
        $this->assertTrue($seasons[1]->end_date->lt($seasons[2]->start_date));
    }

    private function signInAs(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function seasonInput(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Spring Softball',
            'start_date' => '2027-04-01',
            'end_date' => '2027-04-30',
        ], $overrides);
    }
}
