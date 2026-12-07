<?php

namespace App\Console\Commands;

use App\Actions\Access\SyncAccessCatalog;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

class SyncCatalogs extends Command
{
    use ConfirmableTrait;

    protected $signature = 'app:sync {catalog* : One or more catalogs to synchronize (access)} {--force : Allow catalog changes against a production database}';

    protected $description = 'Reconcile the selected code-owned catalog without changing user accounts';

    public function handle(SyncAccessCatalog $catalog): int
    {
        $available = ['access' => $catalog];
        $names = $this->argument('catalog');

        if (! is_array($names) || $names === [] || array_diff($names, array_keys($available)) !== []) {
            $this->error(__('installer.catalog_unknown'));

            return self::INVALID;
        }

        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        foreach (array_unique($names) as $name) {
            $available[$name]();
        }

        $this->info(__('installer.catalog_synced'));

        return self::SUCCESS;
    }
}
