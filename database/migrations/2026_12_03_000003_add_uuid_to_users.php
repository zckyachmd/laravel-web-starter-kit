<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'uuid')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->uuid('uuid')->nullable();
            });
        }

        if (! Schema::hasIndex('users', ['uuid'], 'unique')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unique('uuid');
            });
        }

        foreach (DB::table('users')->whereNull('uuid')->select('id')->lazyById() as $user) {
            DB::table('users')->where('id', $user->id)->whereNull('uuid')->update(['uuid' => (string) Str::uuid7()]);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('uuid')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['uuid']);
            $table->dropColumn('uuid');
        });
    }
};
