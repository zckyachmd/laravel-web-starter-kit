<?php

namespace Tests\Feature;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_local_showcase_renders_bilingual_primitives_without_database_queries(): void
    {
        $queries = 0;

        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries++;
        });

        $this->get('/__dev/design-system')
            ->assertOk()
            ->assertSee('data-theme="system"', false)
            ->assertSee(__('design-system.title'))
            ->assertSee(__('design-system.long_label', [], 'en'))
            ->assertSee(__('design-system.long_label', [], 'id'))
            ->assertSee(__('design-system.required'))
            ->assertDontSee('design-system.')
            ->assertSee('role="switch"', false)
            ->assertSee('aria-invalid="true"', false);

        $this->assertSame(0, $queries);
    }

    public function test_local_showcase_is_hidden_outside_local_or_testing_environments(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get('/__dev/design-system')->assertNotFound();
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
    }

    public function test_design_system_translations_have_matching_keys(): void
    {
        $english = require lang_path('en/design-system.php');
        $indonesian = require lang_path('id/design-system.php');

        $this->assertEqualsCanonicalizing(array_keys($english), array_keys($indonesian));
    }
}
