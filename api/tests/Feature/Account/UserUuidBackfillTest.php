<?php

namespace Tests\Feature\Account;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserUuidBackfillTest extends TestCase
{
    use DatabaseMigrations;

    public function test_backfill_resumes_on_populated_mysql_without_replacing_saved_uuids(): void
    {
        $migration = require database_path('migrations/2026_12_03_000003_add_uuid_to_users.php');
        $migration->down();
        Schema::table('users', fn (Blueprint $table) => $table->uuid('uuid')->nullable());
        $saved = (string) Str::uuid7();
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Backfilled', 'email' => 'saved@example.test', 'password' => 'fixture', 'uuid' => $saved],
            ['id' => 2, 'name' => 'Pending', 'email' => 'pending@example.test', 'password' => 'fixture', 'uuid' => null],
        ]);

        $migration->up();
        $generated = DB::table('users')->where('id', 2)->value('uuid');
        $this->assertTrue(Str::isUuid($generated, 7));
        $this->assertNotSame($saved, $generated);
        $this->assertTrue(Schema::hasIndex('users', ['uuid'], 'unique'));
        $this->assertFalse(Schema::getColumns('users')[array_search('uuid', Schema::getColumnListing('users'), true)]['nullable']);

        $migration->up();
        $this->assertSame([$saved, $generated], DB::table('users')->orderBy('id')->pluck('uuid')->all());
    }
}
