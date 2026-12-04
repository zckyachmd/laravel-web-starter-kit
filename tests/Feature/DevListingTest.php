<?php

namespace Tests\Feature;

use Tests\TestCase;

class DevListingTest extends TestCase
{
    private const URL = '/__dev/design-system';

    public function test_listing_uses_bounded_query_context_and_distinguishes_empty_results(): void
    {
        $this->get(self::URL.'?sort=name&per_page=5')
            ->assertOk()
            ->assertSee('aria-label="Actions for Design Ops"', false)
            ->assertSee('id="workspace-heading"', false)
            ->assertSee('id="listing-preview"', false)
            ->assertSee('Design Ops')
            ->assertSee('Page 1 of 3')
            ->assertSee('1–5 of 12 rows')
            ->assertSee('rel="next"', false);

        $this->get(self::URL.'?sort=name&per_page=5&page=2')
            ->assertOk()
            ->assertSee('Mobile Navigation and Accessibility Review')
            ->assertSee('Page 2 of 3')
            ->assertSee('6–10 of 12 rows')
            ->assertDontSee('aria-label="Actions for Design Ops"', false);

        $this->get(self::URL.'?q=unknown-fixture&status=active')->assertOk()->assertSee('No matching workspaces')->assertSee('0 rows');
        $this->get(self::URL.'?q=workspace&status=active&view=managed&from=2026-11-01&per_page=5')
            ->assertOk()
            ->assertSee('rel="next"', false)
            ->assertSee('q=workspace&amp;status=active&amp;view=managed', false)
            ->assertSee('from=2026-11-01&amp;per_page=5', false);
        $this->get(self::URL.'?sort=status&per_page=10')->assertOk()->assertDontSee('class="ds-toolbar-reset"', false);
        $this->get(self::URL.'/listings')->assertNotFound();
    }

    public function test_invalid_query_and_arrays_are_rejected_without_breaking_the_view(): void
    {
        $this->get(self::URL.'?sort=unknown&per_page=1000&q[]=not-a-string')
            ->assertRedirect(route('dev.design-system'))
            ->assertSessionHasErrors(['sort', 'per_page', 'q']);
    }

    public function test_read_only_rows_do_not_offer_or_accept_mutation(): void
    {
        $this->get(self::URL.'?q=Mobile+Navigation')
            ->assertOk()
            ->assertSee('Read only')
            ->assertDontSee('mode=edit')
            ->assertDontSee('mode=confirm');

        $this->get(self::URL.'?mode=edit&row=6')->assertForbidden();
        $this->get(self::URL.'?mode=detail&row=6')
            ->assertOk()
            ->assertSee('id="listing-detail-row-6"', false)
            ->assertSee('Page 2 of 3')
            ->assertSee('cannot be changed')
            ->assertDontSee('data-overlay-variant="drawer"', false);
        $this->get(self::URL.'?q=Design+Ops&mode=detail&row=6')->assertNotFound();
        $this->post(self::URL, ['intent' => 'delete', 'id' => 6])->assertForbidden();
        $this->post(self::URL, ['intent' => 'archive', 'ids' => [1, 6]])->assertForbidden();
        $this->assertNull(session('dev.listings.rows'));
    }

    public function test_preview_actions_validate_without_changing_data(): void
    {
        $this->from(self::URL.'?mode=edit&row=1')
            ->post(self::URL, ['intent' => 'save', 'id' => 1, 'name' => ''])
            ->assertRedirect(self::URL.'?mode=edit&row=1')
            ->assertSessionHasErrors('name');

        $this->post(self::URL.'?sort=name&page=1', ['intent' => 'save', 'id' => 1, 'name' => 'New demo name'])
            ->assertStatus(303)
            ->assertRedirect(route('dev.design-system', ['sort' => 'name', 'page' => '1']).'#listing-preview')
            ->assertSessionHas('listing_preview_result', 'save');
        $this->get(self::URL.'?q=New+demo+name')->assertOk()->assertSee('No matching workspaces');

        $this->post(self::URL, ['intent' => 'archive', 'ids' => [1, 2]])->assertStatus(303)->assertSessionHas('listing_preview_result', 'archive');
        $this->get(self::URL.'?q=Design+Ops&status=active')->assertOk()->assertSee('Design Ops');
        $this->post(self::URL, ['intent' => 'delete', 'id' => 1])->assertStatus(303)->assertSessionHas('listing_preview_result', 'delete');
        $this->get(self::URL.'?mode=detail&row=1')->assertOk()->assertSee('Design Ops');
        $this->assertNull(session('dev.listings.rows'));
    }

    public function test_cached_dev_route_is_rejected_in_production_and_staging(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->get(self::URL)->assertNotFound();
        $this->withSession(['_token' => 'listing-csrf-fixture'])
            ->post(self::URL, ['_token' => 'listing-csrf-fixture'])
            ->assertNotFound();

        $this->app->detectEnvironment(fn (): string => 'staging');
        $this->get(self::URL)->assertNotFound();
    }
}
