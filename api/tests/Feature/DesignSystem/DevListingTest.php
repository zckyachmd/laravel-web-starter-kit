<?php

namespace Tests\Feature\DesignSystem;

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

    public function test_catalog_validates_its_specimen_parameters_alongside_listing_context(): void
    {
        $url = self::URL.'?q=workspace&sort=name&per_page=5&page=2';

        $this->get($url.'&toast_preview=1&overlay=modal&overlay_size=fullscreen')
            ->assertOk()
            ->assertViewHas('query', ['q' => 'workspace', 'sort' => 'name', 'per_page' => '5', 'page' => 2])
            ->assertViewHas('toastPreview', 'bottom-end')
            ->assertViewHas('overlay', 'modal')
            ->assertViewHas('overlaySize', 'fullscreen');

        $this->get($url.'&toast_preview=invalid')
            ->assertRedirect(route('dev.design-system'))
            ->assertSessionHasErrors('toast_preview');

        $this->get($url.'&toast_preview=1&dir=invalid')
            ->assertRedirect(route('dev.design-system'))
            ->assertSessionHasErrors('dir')
            ->assertSessionDoesntHaveErrors('toast_preview');
    }

    public function test_header_filter_options_include_rows_from_other_pages_and_preserve_sort(): void
    {
        $this->get(self::URL.'?per_page=5')
            ->assertOk()
            ->assertSee('value="Training"', false)
            ->assertSee('href="'.e(route('dev.design-system', ['per_page' => 5, 'sort' => 'name', 'dir' => 'desc']).'#listing-preview').'"', false)
            ->assertDontSee('amp;amp;dir', false)
            ->assertDontSee('aria-label="Actions for Training"', false);

        $this->get(self::URL.'?name_filter=Training&sort=updated&dir=desc')
            ->assertOk()
            ->assertSee('aria-label="Actions for Training"', false)
            ->assertDontSee('aria-label="Actions for Design Ops"', false)
            ->assertSee('aria-sort="descending"', false)
            ->assertSee('name="name_filter" value="Training"', false);

        $this->get(self::URL.'?updated_filter=2026-11-12')
            ->assertOk()
            ->assertSee('aria-label="Actions for Training"', false)
            ->assertDontSee('aria-label="Actions for Design Ops"', false);

        $this->get(self::URL.'?name_filter[]=Training')
            ->assertRedirect(route('dev.design-system'))
            ->assertSessionHasErrors('name_filter');
    }

    public function test_catalog_renders_shared_drawer_and_registered_icon_names(): void
    {
        $this->get(self::URL.'?overlay=drawer')
            ->assertOk()
            ->assertSee('data-overlay-variant="drawer"', false)
            ->assertSee('id="overlay-example-title"', false)
            ->assertSee('Filter x')
            ->assertSee('id="tooltip-example"', false)
            ->assertSee('data-tooltip-side="right"', false)
            ->assertSee('id="card-examples-heading"', false)
            ->assertSee('class="ds-card ds-card--collapsible"', false)
            ->assertSee('method="dialog" id="overlay-example-title-close"', false);

        $this->get(self::URL.'?overlay=confirm')
            ->assertOk()
            ->assertSee('data-overlay-variant="confirm"', false)
            ->assertSee('aria-describedby="preview-confirm-description"', false)
            ->assertSee('name="example_time" value="09:30"', false);

        $this->get(self::URL.'?overlay=modal&overlay_size=fullscreen')
            ->assertOk()
            ->assertSee('data-overlay-size="fullscreen"', false)
            ->assertSee('#overlay-modal-fullscreen', false);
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
            ->assertDontSee('mode=edit&amp;row=6', false)
            ->assertDontSee('mode=confirm');

        $this->get(self::URL.'?mode=edit&row=6')->assertForbidden();
        $this->get(self::URL.'?mode=detail&row=6')
            ->assertOk()
            ->assertSee('id="listing-detail-row-6"', false)
            ->assertSee('Page 2 of 3')
            ->assertSee('cannot be changed')
            ->assertViewHas('overlay', fn ($overlay): bool => $overlay === null);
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

    public function test_visual_preview_shows_controls_and_preserves_seconds_in_native_payload(): void
    {
        $response = $this->get(self::URL.'?date_specimen=1&example_date=2026-11-06&example_date_time=2026-11-06T17:45:08&example_date_time_zone=Asia%2FMakassar&example_time=08%3A45%3A07&example_time_zone=UTC&toast_preview=1');
        $response->assertOk()
            ->assertSee('id="icon-catalog-heading"', false)
            ->assertDontSee('id="catalog-index"', false)
            ->assertDontSee('data-catalog-entry', false)
            ->assertSee('id="date-preview-payload"', false)
            ->assertSee('Asia/Makassar')
            ->assertSee('2026-11-06T17:45:08')
            ->assertSee('08:45:07')
            ->assertDontSee('example_time_zone')
            ->assertSee('data-toast-return="toast-example-trigger"', false);

        $this->get(self::URL.'?date_specimen=1&example_date_time_zone=Invalid')
            ->assertRedirect(route('dev.design-system'))
            ->assertSessionHasErrors('example_date_time_zone');
    }

    public function test_invalid_modal_submit_restores_size_and_field_error_without_a_listing_error(): void
    {
        $url = route('dev.design-system', ['sort' => 'name', 'overlay' => 'modal', 'overlay_size' => 'fullscreen']).'#overlay-example-title';
        $response = $this->post(self::URL.'?sort=name', ['intent' => 'save', 'id' => 1, 'name' => '   ', 'preview_overlay_size' => 'fullscreen'])
            ->assertStatus(303)
            ->assertRedirect($url)
            ->assertSessionHasErrors('name', null, 'previewOverlay');

        $cookieName = config('session.cookie');
        $cookie = $response->getCookie($cookieName, decrypt: false);
        $this->assertNotNull($cookie);
        $this->withUnencryptedCookie($cookieName, $cookie->getValue())->get($url)->assertOk()
            ->assertSee('data-overlay-size="fullscreen"', false)
            ->assertSee('id="overlay-workspace-name-error"', false)
            ->assertDontSee('id="listing-error-summary"', false);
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
