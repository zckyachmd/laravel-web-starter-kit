<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class WorkspaceShellTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_dashboard_is_the_authenticated_primary_workspace_and_has_no_fixture_links(): void
    {
        $this->get('/dashboard')->assertUnauthorized();
        $this->get('/dashboard/help')->assertUnauthorized();

        $user = User::factory()->make(['name' => 'Jamie Reader']);
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Jamie Reader')
            ->assertSee('data-app-shell', false)
            ->assertSee(route('dashboard.help'))
            ->assertSee('No workspace data yet')
            ->assertDontSee('/__dev/')
            ->assertDontSee('Alya Maulana')
            ->assertDontSee('Recent workspaces');

        $this->get('/dashboard/help')->assertOk()->assertSee('Find your way around')->assertDontSee('fixture data');
    }

    public function test_workspace_dashboard_renders_real_composites_and_identity(): void
    {
        config()->set(['app.name' => 'Example Workspace', 'app.version' => '2.3.4']);

        $this->get(route('dev.workspace'))
            ->assertOk()
            ->assertSee('data-app-shell', false)
            ->assertSee('Example Workspace')
            ->assertSee('Version 2.3.4')
            ->assertSee(route('dev.workspace.help'))
            ->assertSee('id="workspace-command"', false)
            ->assertSee('id="workspace-recent"', false)
            ->assertSee('View chart data');

        $this->get(route('dev.workspace.help'))->assertOk()->assertSee('Find your way around');
    }

    public function test_workspace_reuses_listing_validation_and_keeps_action_on_the_workspace_route(): void
    {
        $this->get(route('dev.workspace.listings', ['q' => 'Design Ops']))
            ->assertOk()
            ->assertSee('data-app-shell', false)
            ->assertSee('data-listing-preview', false)
            ->assertSee('Design Ops');

        $this->get(route('dev.workspace.listings', ['sort' => 'incorrect']))
            ->assertRedirect(route('dev.workspace.listings'))
            ->assertSessionHasErrors('sort');

        $this->post(route('dev.workspace.listing-action', ['q' => 'Design Ops']), ['intent' => 'archive', 'ids' => [1]])
            ->assertStatus(303)
            ->assertRedirect(route('dev.workspace.listings', ['q' => 'Design Ops']).'#listing-preview');
    }

    public function test_directory_filters_access_and_creation_remains_a_fixture(): void
    {
        $filtered = route('dev.workspace.listings', ['visibility' => 'public']);
        $this->get($filtered)
            ->assertOk()
            ->assertSee('Help Desk')
            ->assertDontSee('id="listing-row-1"', false);

        $this->get(route('dev.workspace.listings', ['mode' => 'create']))
            ->assertOk()
            ->assertSee('name="intent" value="create"', false);

        $this->post(route('dev.workspace.listing-action', ['visibility' => 'public']), [
            'intent' => 'create',
            'name' => 'Example practice workspace',
        ])->assertStatus(303)->assertRedirect($filtered.'#listing-preview');

        $this->get($filtered)->assertSee('Preview action submitted. No data was changed.')
            ->assertDontSee('Example practice workspace');
        $this->post(route('dev.design-system.listing-action'), [
            'intent' => 'create',
            'name' => 'Example practice workspace',
        ])->assertSessionHasErrors('intent');
    }

    public function test_localization_is_retained_when_using_the_help_link(): void
    {
        $this->get(route('dev.workspace', ['lang' => 'id']))
            ->assertOk()
            ->assertHeader('Content-Language', 'id')
            ->assertSee('Bantuan');

        $this->get(route('dev.workspace.help'))
            ->assertOk()
            ->assertHeader('Content-Language', 'id')
            ->assertSee('Cara menggunakan ruang kerja');
    }

    public function test_cached_dev_routes_fail_closed_in_non_preview_environments(): void
    {
        foreach (['production', 'staging'] as $environment) {
            $this->app->detectEnvironment(fn (): string => $environment);

            $this->get('/__dev/workspace')->assertNotFound();
            $this->get('/__dev/workspace/listings')->assertNotFound();
            $this->withSession(['_token' => 'workspace-preview-test'])
                ->post('/__dev/workspace/listings', ['_token' => 'workspace-preview-test', 'intent' => 'archive', 'ids' => [1]])
                ->assertNotFound();
            $this->get('/__dev/workspace/help')->assertNotFound();
        }
    }
}
