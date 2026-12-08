<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_mysql_factory_and_database_drivers_work(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('starter_kit_test', DB::connection()->getDatabaseName());
        $this->assertStringStartsWith('8.4.', DB::selectOne('select version() as version')->version);
        $engines = DB::select("select distinct engine from information_schema.tables where table_schema = database() and table_type = 'BASE TABLE'");
        $this->assertNotEmpty($engines);
        foreach ($engines as $engine) {
            $this->assertSame('InnoDB', $engine->ENGINE);
        }

        $user = User::factory()->create();
        $this->assertIsInt($user->getKey());
        $this->assertTrue(Str::isUuid($user->getRouteKey(), 7));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);

        config(['cache.default' => 'database', 'session.driver' => 'database', 'queue.default' => 'database']);
        Cache::store('database')->put('foundation-test', 'value', 60);
        $this->assertSame('value', Cache::store('database')->get('foundation-test'));
        $this->assertDatabaseHas('cache', ['key' => config('cache.prefix').'foundation-test']);

        $handler = Session::driver('database')->getHandler();
        $this->assertTrue($handler->write('foundation-session', 'payload'));
        $this->assertSame('payload', $handler->read('foundation-session'));
        $this->assertDatabaseHas('sessions', ['id' => 'foundation-session']);

        Queue::connection('database')->pushRaw('{"job":"foundation"}');
        $this->assertDatabaseCount('jobs', 1);
    }
}
