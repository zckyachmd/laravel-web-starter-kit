<?php

namespace App\Console\Commands;

use App\Actions\Access\SyncAccessCatalog;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

class SyncCatalogs extends Command
{
    use ConfirmableTrait;

    protected $signature = 'app:sync {catalog : Catalog to synchronize (access)} {--force : Allow catalog changes against a production database}';

    protected $description = 'Reconcile the selected code-owned catalog without changing user accounts';

    public function handle(SyncAccessCatalog $catalog): int
    {
        if ($this->argument('catalog') !== 'access') {
            $this->error(__('installer.catalog_unknown'));

            return self::INVALID;
        }

        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $catalog();

        $this->info(__('installer.catalog_synced'));

        return self::SUCCESS;
    }
}
