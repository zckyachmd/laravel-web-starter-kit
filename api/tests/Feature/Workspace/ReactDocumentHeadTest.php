<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReactDocumentHeadTest extends TestCase
{
    public function test_react_documents_render_the_shared_head_without_the_blade_engine(): void
    {
        $this->bootWorkspace('true');
        $this->withoutExceptionHandling();
        $resolver = app('view.engine.resolver');
        $resolver->forget('blade');
        $resolver->register('blade', static function (): never {
            throw new \LogicException('A React-owned document tried to render through Blade.');
        });

        $this->actingAs(User::factory()->make());
        foreach ([
            '/dashboard' => 'workspace-app',
            '/dashboard/help' => 'workspace-app',
            '/account/profile' => 'workspace-app',
            '/account/preferences' => 'workspace-app',
            '/account/profile/react' => 'workspace-app',
            '/account/preferences/react' => 'workspace-app',
        ] as $path => $mount) {
            $response = $this->get($path)->assertOk()
                ->assertSee('id="'.$mount.'"', false)
                ->assertSee('name="robots" content="noindex"', false);
            if ($path === '/account/preferences/react') {
                $response->assertSee('data-preferences-pilot', false)
                    ->assertSeeInOrder(['<noscript>', 'href="'.route('account.preferences.edit').'"', '</noscript>'], false);
            } else {
                $response->assertDontSee('data-preferences-pilot', false);
            }

            if ($path === '/account/profile/react') {
                $response->assertSee('data-profile-pilot', false)
                    ->assertSeeInOrder(['<noscript>', 'href="'.route('account.profile.show').'"', '</noscript>'], false);
            } else {
                $response->assertDontSee('data-profile-pilot', false);
            }

            $this->assertSharedHead($response);
        }
    }

    public function test_blade_fallbacks_still_include_the_same_shared_head(): void
    {
        $this->bootWorkspace('false');
        $this->assertSharedHead($this->get('/login')->assertOk());

        $response = $this->actingAs(User::factory()->make())->get('/dashboard')->assertOk()
            ->assertViewIs('pages.workspace.dashboard.index')
            ->assertDontSee('id="workspace-app"', false);
        $this->assertSharedHead($response);
    }

    private function assertSharedHead(TestResponse $response): void
    {
        $response->assertSeeInOrder([
            'localStorage.getItem(`starter-kit:${name}`)',
            '<link rel="preconnect" href="https://fonts.googleapis.com">',
            '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>',
            'Plus+Jakarta+Sans:wght@200..800&amp;display=swap',
            '</head>',
        ], false);
        $html = (string) $response->getContent();
        $this->assertSame(1, substr_count($html, 'Plus+Jakarta+Sans:wght@200..800'));
        $this->assertSame(1, substr_count($html, 'starter_kit_appearance='));
    }

    private function bootWorkspace(string $react): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV,
            'APP_MODE' => 'hybrid', 'APP_REACT_WORKSPACE' => $react,
            'APP_PROFILE_PILOT' => 'true', 'APP_PREFERENCES_PILOT' => 'true',
            'AUTH_EMAIL_VERIFICATION' => 'false',
        ];
        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
