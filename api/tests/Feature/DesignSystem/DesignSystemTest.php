<?php

namespace Tests\Feature\DesignSystem;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\View\ViewException;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_searchable_select_retains_the_native_submitted_field(): void
    {
        $this->blade('<x-ui.label for="team">Team</x-ui.label><x-ui.select id="team" name="team" searchable><option value="ops">Operations</option></x-ui.select>')
            ->assertSee('data-ui-select-searchable', false)
            ->assertSee('name="team"', false)
            ->assertSee('aria-autocomplete="list"', false)
            ->assertSee('role="status"', false);

        $this->blade('<x-ui.select name="team"><option value="ops">Operations</option></x-ui.select>')
            ->assertDontSee('aria-autocomplete="list"', false);
    }

    public function test_local_showcase_renders_bilingual_primitives_without_database_queries(): void
    {
        $queries = 0;

        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries++;
        });

        $this->get('/__dev/design-system')
            ->assertOk()
            ->assertViewIs('pages.design-system.index')
            ->assertSee('data-theme="system"', false)
            ->assertSee(__('design-system.catalog.title'))
            ->assertSee('data-preview-brand', false)
            ->assertSee('popovertarget="preview-preferences"', false)
            ->assertSee('popovertarget="preview-language"', false)
            ->assertSee(__('design-system.locale.long_label', [], 'en'))
            ->assertSee(__('design-system.locale.long_label', [], 'id'))
            ->assertSee(__('ui.required'))
            ->assertDontSee('design-system.')
            ->assertDontSee('workspace-preview.listings.')
            ->assertDontSee('ui.date.')
            ->assertSee('role="switch"', false)
            ->assertSee('data-ui-select', false)
            ->assertSee('data-ui-select-trigger', false)
            ->assertSee('aria-invalid="true"', false);

        $this->assertSame(0, $queries);
    }

    public function test_language_button_changes_only_the_preview_locale(): void
    {
        config(['app.locale' => 'en']);
        app()->setLocale('en');

        $this->get('/__dev/design-system?lang=id')
            ->assertOk()
            ->assertHeader('Content-Language', 'id')
            ->assertSee('<html lang="id"', false)
            ->assertSee('data-clock-format="12"', false);

        $this->get('/__dev/design-system')
            ->assertOk()
            ->assertHeader('Content-Language', 'id');

        $this->get('/')
            ->assertHeader('Content-Language', 'en');

        $this->get('/__dev/design-system?lang=en')
            ->assertOk()
            ->assertHeader('Content-Language', 'en');
    }

    public function test_stale_local_showcase_route_fails_closed_in_production_and_staging(): void
    {
        // The route is already registered in the testing app, simulating a locally cached route.
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->get('/__dev/design-system')->assertNotFound();

        $this->app->detectEnvironment(fn (): string => 'staging');
        $this->get('/__dev/design-system')->assertNotFound();
    }

    public function test_select_form_round_trips_only_allowlisted_showcase_values(): void
    {
        $this->get('/__dev/design-system?category=two')
            ->assertOk()
            ->assertSee('<option value="two" selected>', false)
            ->assertSee(__('design-system.specimen.preview_result', ['workspace' => __('design-system.forms.option_two')]));

        $this->get('/__dev/design-system?category=%3Cscript%3E')
            ->assertOk()
            ->assertSee('<option value="">', false)
            ->assertDontSee('value="<script>"', false)
            ->assertDontSee('id="example-category-result"', false);
    }

    public function test_specimen_actions_share_the_native_category_form(): void
    {
        $response = $this->get('/__dev/design-system')->assertOk();

        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*type="submit")(?=[^>]*form="example-category-form")[^>]*>/', (string) $response->getContent());
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*type="reset")(?=[^>]*form="example-category-form")[^>]*>/', (string) $response->getContent());
        $response->assertSee('aria-describedby="example-category-help"', false)
            ->assertSee('aria-describedby="example-switch-help"', false);
    }

    public function test_blade_primitives_forward_attributes_and_connect_validation_errors(): void
    {
        $button = $this->blade('<x-ui.button id="save" type="submit" variant="outline" size="sm" class="custom-class">Save</x-ui.button>');
        $button->assertSee('id="save"', false)
            ->assertSee('type="submit"', false)
            ->assertSee('ui-button--outline', false)
            ->assertSee('ui-button--sm', false)
            ->assertSee('custom-class', false);

        $field = $this->blade('<x-ui.input id="email" name="email" type="email" aria-describedby="email-help" :error="$message" /><x-ui.field-error for="email">Invalid email</x-ui.field-error><x-ui.textarea id="notes" name="notes" aria-describedby="notes-help" :error="$message" /><x-ui.field-error for="notes">Invalid notes</x-ui.field-error><x-ui.select id="category" name="category" aria-describedby="category-help" :error="$message"><option value="">Choose</option></x-ui.select><x-ui.field-error for="category">Invalid category</x-ui.field-error>', [
            'message' => 'Invalid email',
        ]);
        $field->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="email-help email-error"', false)
            ->assertSee('aria-describedby="notes-help notes-error"', false)
            ->assertSee('aria-describedby="category-help category-error"', false)
            ->assertSee('id="email-error"', false)
            ->assertSee('Invalid email');

        $disabled = $this->blade('<x-ui.button disabled>Unavailable</x-ui.button>');
        $disabled->assertSee('type="button"', false)
            ->assertSee('disabled', false)
            ->assertSee('ui-button--primary', false);

        $ariaDisabled = $this->blade('<x-ui.button aria-disabled="true">Unavailable</x-ui.button>');
        $ariaDisabled->assertSee('disabled', false)
            ->assertDontSee('aria-disabled', false);

        $dynamicAriaDisabled = true;
        $dynamicDisabled = $this->blade('<x-ui.button type="submit" :aria-disabled="$dynamicAriaDisabled">Unavailable</x-ui.button>', compact('dynamicAriaDisabled'));
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*type="submit")(?=[^>]*disabled)(?![^>]*aria-disabled)[^>]*>/', (string) $dynamicDisabled);

        $loading = $this->blade('<x-ui.button loading>Saving</x-ui.button>');
        $loading->assertSee('disabled', false)
            ->assertSee('aria-busy="true"', false);

        $icons = $this->blade('<x-ui.button icon="plus" variant="ghost" label="Add small" size="sm" /><x-ui.button icon="plus" variant="ghost" label="Add default" /><x-ui.button icon="plus" variant="ghost" label="Add large" size="lg" />');
        $icons->assertSee('ui-icon-button', false)
            ->assertSee('ui-button--sm', false)
            ->assertSee('ui-button--md', false)
            ->assertSee('ui-button--lg', false)
            ->assertSee('aria-label="Add small"', false)
            ->assertSee('aria-label="Add default"', false)
            ->assertSee('aria-label="Add large"', false);
    }

    public function test_loading_and_aria_disabled_submitters_render_as_native_disabled_controls(): void
    {
        $form = $this->blade('<form method="post"><x-ui.button id="unavailable" type="submit" name="action" value="unavailable" aria-disabled="true">Unavailable</x-ui.button><x-ui.button id="pending" type="submit" name="action" value="pending" loading>Saving</x-ui.button></form>');
        $html = (string) $form;

        $form->assertSee('<form method="post"', false)
            ->assertSee('id="unavailable"', false)
            ->assertSee('id="pending"', false)
            ->assertSee('type="submit"', false)
            ->assertSee('aria-busy="true"', false)
            ->assertDontSee('aria-disabled', false);

        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*id="unavailable")(?=[^>]*disabled)(?![^>]*aria-disabled)[^>]*>/', $html);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*id="pending")(?=[^>]*disabled)(?=[^>]*aria-busy="true")[^>]*>/', $html);
        $this->assertSame(2, substr_count((string) $form, ' disabled'));
    }

    public function test_primitive_semantic_levels_sizes_and_invalid_native_button_types_are_stable(): void
    {
        $components = $this->blade('<x-ui.heading level="3" size="title">A short title</x-ui.heading><x-ui.heading size="unknown">Fallback title</x-ui.heading><x-ui.button type="anchor">Continue</x-ui.button><x-ui.separator orientation="vertical" /><x-ui.separator orientation="diagonal" />');

        $components->assertSee('<h3 class="ui-heading ui-heading--title">A short title</h3>', false)
            ->assertSee('ui-heading--section', false)
            ->assertSee('aria-orientation="vertical"', false)
            ->assertSee('<hr role="separator" aria-orientation="horizontal"', false);

        $this->assertMatchesRegularExpression('/<button\s+type="button"/', (string) $components);
    }

    public function test_design_system_translations_have_matching_keys(): void
    {
        $english = require lang_path('en/design-system.php');
        $indonesian = require lang_path('id/design-system.php');

        $this->assertEqualsCanonicalizing(array_keys($english), array_keys($indonesian));
    }

    public function test_select_keeps_a_native_form_control_until_enhanced_and_rejects_multiple_mode(): void
    {
        $select = $this->blade('<x-ui.select id="category" name="category" required><option value="">Choose</option><option value="one">One</option></x-ui.select>');
        $select->assertSee('data-ui-select-native', false)
            ->assertSee('name="category"', false)
            ->assertSee('required', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('data-ui-select-trigger', false)
            ->assertSee('hidden', false);

        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('single selection only');
        $this->blade('<x-ui.select id="category" name="category" multiple><option>One</option></x-ui.select>');
    }

    public function test_basic_file_and_password_controls_preserve_native_behavior(): void
    {
        $view = $this->blade('<x-ui.input type="file" id="attachment" name="attachment[]" accept=".pdf" multiple aria-describedby="attachment-help" value="should-not-render" :error="$message" /><x-ui.input type="password" reveal id="password" name="password" autocomplete="new-password" value="also-not-rendered" :error="$message" />', [
            'message' => 'Invalid',
        ]);

        $view->assertSee('type="file"', false)
            ->assertSee('accept=".pdf"', false)
            ->assertSee('multiple')
            ->assertSee('aria-describedby="attachment-help attachment-error"', false)
            ->assertSee('type="password"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('data-ui-password-toggle')
            ->assertDontSee('tabindex="-1"', false)
            ->assertSee('id="password-shortcut"', false)
            ->assertSee('hidden')
            ->assertDontSee('should-not-render')
            ->assertDontSee('also-not-rendered');
    }

    public function test_buttons_share_icon_geometry_and_keep_link_semantics(): void
    {
        $button = $this->blade('<x-ui.button type="submit" leading-icon="filter" trailing-icon="chevron-right">Apply filters</x-ui.button>');
        $button->assertSee('type="submit"', false)->assertSee('ui-button__icon', false)->assertSee('aria-hidden="true"', false);
        $link = $this->blade('<x-ui.button href="/items" variant="ghost" leading-icon="filter-x">Clear filters</x-ui.button>');
        $link->assertSee('href="/items"', false)->assertSee('Clear filters')->assertDontSee('<button', false);
        $this->blade('<x-ui.button href="/items" disabled>Unavailable</x-ui.button>')
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee('href="/items"', false);
    }
}
