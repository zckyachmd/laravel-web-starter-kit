<?php

namespace Tests\Feature;

use Tests\TestCase;

class WorkspaceShellTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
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
            $this->post('/__dev/workspace/listings', ['intent' => 'archive', 'ids' => [1]])->assertNotFound();
            $this->get('/__dev/workspace/help')->assertNotFound();
        }
    }
}
