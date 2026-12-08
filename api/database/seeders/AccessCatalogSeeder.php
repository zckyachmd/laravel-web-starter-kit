<?php

namespace Database\Seeders;

use App\Actions\Access\SyncAccessCatalog;
use Illuminate\Database\Seeder;

class AccessCatalogSeeder extends Seeder
{
    public function run(SyncAccessCatalog $sync): void
    {
        $sync();
    }
}
