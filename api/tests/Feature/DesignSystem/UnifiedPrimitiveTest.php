<?php

namespace Tests\Feature\DesignSystem;

use Illuminate\View\ViewException;
use Tests\TestCase;

class UnifiedPrimitiveTest extends TestCase
{
    public function test_input_file_owns_native_attributes_and_file_styling(): void
    {
        $this->blade('<x-ui.input type="file" id="upload" name="docs[]" accept=".pdf" multiple aria-describedby="upload-hint" error="Choose a document." value="must-not-render" />')
            ->assertSee('type="file"', false)
            ->assertSee('ui-file-input', false)
            ->assertSee('name="docs[]"', false)
            ->assertSee('accept=".pdf"', false)
            ->assertSee('multiple', false)
            ->assertSee('aria-describedby="upload-hint upload-error"', false)
            ->assertDontSee('must-not-render');
    }

    public function test_password_reveal_is_opt_in_and_preserves_native_fallback_controls(): void
    {
        $this->blade('<x-ui.input type="password" id="plain-password" name="password" autocomplete="new-password" />')
            ->assertSee('type="password"', false)
            ->assertDontSee('data-ui-password-toggle', false);

        $this->blade('<x-ui.input type="password" reveal id="password" name="password" aria-describedby="password-hint" error="Too short" value="must-not-render" />')
            ->assertSee('type="password"', false)
            ->assertSee('data-ui-password-control', false)
            ->assertSee('data-ui-password-toggle', false)
            ->assertSee('aria-controls="password"', false)
            ->assertDontSee('tabindex="-1"', false)
            ->assertSee('aria-describedby="password-hint password-error"', false)
            ->assertSee('hidden', false)
            ->assertDontSee('must-not-render');
    }

    public function test_icon_only_button_keeps_existing_geometry_and_an_accessible_name(): void
    {
        $this->blade('<x-ui.button icon="plus" label="Add item" size="sm" />')
            ->assertSee('ui-button--sm', false)
            ->assertSee('ui-icon-button', false)
            ->assertSee('aria-label="Add item"', false)
            ->assertSee('aria-hidden="true"', false);

        $this->blade('<x-ui.button icon="plus" aria-labelledby="add-name" href="/items/new" />')
            ->assertSee('aria-labelledby="add-name"', false)
            ->assertSee('href="/items/new"', false)
            ->assertDontSee('<button', false);
    }

    public function test_icon_only_button_rejects_missing_accessible_name(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Icon-only buttons require a label or an accessible name.');
        $this->blade('<x-ui.button icon="plus" />');
    }
}
