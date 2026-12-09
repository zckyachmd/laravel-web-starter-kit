<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class WorkspaceShellTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_rollback_dashboard_keeps_the_authenticated_blade_workspace_and_has_no_fixture_links(): void
    {
        config()->set('app.react_workspace', false);

        $this->get('/dashboard')->assertRedirectToRoute('login');
        $this->getJson('/dashboard')->assertUnauthorized();
        $this->get('/dashboard/help')->assertRedirectToRoute('login');

        $user = User::factory()->make(['name' => 'Jamie Reader']);
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Jamie Reader')
            ->assertSee('data-app-shell', false)
            ->assertSee(route('dashboard.help'))
            ->assertSee('No activity to display')
            ->assertSee('Open workspace guide')
            ->assertDontSee(route('admin.users.index'))
            ->assertDontSee('/__dev/')
            ->assertDontSee('Alya Maulana')
            ->assertDontSee('workspace-preview-security', false)
            ->assertSee('workspace-sign-out', false)
            ->assertSee(route('logout'))
            ->assertDontSee('data-preview-notifications', false)
            ->assertDontSee('app-shell-sidebar__footer', false)
            ->assertDontSee('Design Ops')
            ->assertDontSee('app-shell-topbar-help', false)
            ->assertDontSee('Recent workspaces');

        $this->get('/dashboard/help')->assertOk()->assertSee('Find your way around')->assertDontSee('fixture data');
    }

    public function test_preview_exposes_demo_switcher_and_account_controls_only(): void
    {
        $this->get('/__dev/workspace?preview_context=engineering')
            ->assertOk()
            ->assertSee('Workspace: Engineering')
            ->assertSee('workspace-preview-account', false)
            ->assertSee('workspace-preview-security', false)
            ->assertSee('workspace-sign-out', false)
            ->assertDontSee('Sample activity')
            ->assertDontSee('View details')
            ->assertSee('Scheduled maintenance completed')
            ->assertSee('Mark all as read')
            ->assertSee('Alya Maulana changed')
            ->assertSee('2026-12-04T10:24:00+07:00', false)
            ->assertSee('Unread');

        $this->get('/__dev/workspace?preview_context[]=invalid')->assertOk()->assertSee('Workspace: Design Ops');
    }

    public function test_shell_brand_can_render_a_configured_logo_with_an_icon_fallback(): void
    {
        config()->set(['app.brand_logo' => 'images/workspace-logo.png', 'app.brand_icon' => 'grid']);

        $preview = $this->get('/__dev/workspace')->assertOk();

        $this->assertSame(3, substr_count($preview->getContent(), 'class="app-shell-brand__mark"'));
        $this->assertSame(3, substr_count($preview->getContent(), 'images/workspace-logo.png'));
        $this->assertSame(3, substr_count($preview->getContent(), 'data-shell-brand-image'));
    }

    public function test_context_switcher_only_uses_supplied_destinations(): void
    {
        $context = [
            'label' => 'Workspace',
            'current' => 'Design',
            'options' => [['label' => 'Design', 'url' => '/workspaces/design', 'current' => true]],
        ];
        $render = fn (array $input): string => Blade::render(
            '<x-layouts::admin.components.context-switcher :context="$input" />',
            ['input' => $input],
        );

        $this->assertStringNotContainsString('app-shell-context-switcher', $render($context));

        $context['options'][] = ['label' => 'Engineering', 'url' => '/workspaces/engineering'];
        $menu = $render($context);
        $this->assertStringContainsString('href="/workspaces/engineering"', $menu);
        $this->assertStringContainsString('aria-label="Workspace: Design"', $menu);
        $this->assertStringContainsString('aria-current="true"', $menu);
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
            ->assertSee('View chart data')
            ->assertDontSee('Open workspace guide');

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

    public function test_directory_ignores_catalog_parameters_without_losing_listing_context(): void
    {
        $url = route('dev.workspace.listings', ['q' => 'workspace', 'sort' => 'name', 'per_page' => 5, 'page' => 2]);

        $this->get($url)
            ->assertOk()
            ->assertViewHas('query', ['q' => 'workspace', 'sort' => 'name', 'per_page' => '5', 'page' => 2]);

        $this->get($url.'&toast_preview=invalid&overlay=modal&overlay_size=invalid&date_specimen=1&example_date=invalid')
            ->assertOk()
            ->assertViewHas('query', ['q' => 'workspace', 'sort' => 'name', 'per_page' => '5', 'page' => 2])
            ->assertSee(e(route('dev.workspace.listings', ['q' => 'workspace', 'sort' => 'name', 'per_page' => 5, 'page' => 1]).'#listing-preview'), false)
            ->assertDontSee('toast_preview=', false)
            ->assertDontSee('overlay=modal', false)
            ->assertDontSee('example_date=', false);

        $this->get($url.'&toast_preview=invalid&dir=invalid')
            ->assertRedirect(route('dev.workspace.listings'))
            ->assertSessionHasErrors('dir')
            ->assertSessionDoesntHaveErrors('toast_preview');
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
