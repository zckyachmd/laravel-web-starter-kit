<?php

namespace Tests\Feature\DesignSystem;

use App\Models\User;
use Tests\TestCase;

class DashboardOverviewCatalogTest extends TestCase
{
    public function test_catalog_pairs_an_empty_state_with_a_labeled_fixture_range_and_matching_list(): void
    {
        $this->withoutVite();
        $dates = ['from' => '2026-12-02', 'to' => '2026-12-04'];

        foreach (['en', 'id'] as $locale) {
            $this->get(route('dev.design-system', ['lang' => $locale]))
                ->assertOk()
                ->assertSee('href="#dashboard-overview"', false)
                ->assertSeeInOrder([
                    'id="dashboard-overview-empty"',
                    __('design-system.dashboard_overview.empty_heading', [], $locale),
                    route('dev.workspace.help'),
                    'id="dashboard-overview-populated"',
                    __('design-system.dashboard_overview.measure', [], $locale),
                    __('design-system.dashboard_overview.fixture', [], $locale),
                    'data-dashboard-overview-count>5</p>',
                    'datetime="2026-12-02"',
                    'datetime="2026-12-04"',
                    e(route('dev.workspace.listings', $dates)).'#listing-preview',
                ], false);
        }

        $this->get(route('dev.workspace.listings', $dates))
            ->assertOk()
            ->assertViewHas('listing', static fn ($listing): bool => $listing->total() === 5)
            ->assertDontSee('data-dashboard-overview-count', false);

        $this->get(route('dev.workspace.help'))
            ->assertOk()
            ->assertDontSee('data-dashboard-overview-count', false);
    }

    public function test_catalog_never_appears_in_the_live_dashboard_or_through_cached_preview_routes(): void
    {
        $this->withoutVite();
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->get('/__dev/design-system')->assertNotFound();
        $this->get('/__dev/workspace/help')->assertNotFound();
        $this->get('/__dev/workspace/listings?from=2026-12-02&to=2026-12-04')->assertNotFound();

        $this->actingAs(User::factory()->make());

        config(['app.react_workspace' => false]);

        $this->get('/dashboard')->assertOk()
            ->assertDontSee('dashboard-overview-populated', false)
            ->assertDontSee('data-dashboard-overview-count', false)
            ->assertDontSee('/__dev/');
    }
}
