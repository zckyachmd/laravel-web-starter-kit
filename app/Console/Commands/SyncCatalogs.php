<?php

namespace App\Console\Commands;

use App\Actions\Access\SyncAccessCatalog;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

class SyncCatalogs extends Command
{
    use ConfirmableTrait;

    protected $signature = 'app:sync-catalogs {--force : Allow catalog changes against a production database}';

    protected $description = 'Reconcile code-owned access entries without provisioning an account';

    public function handle(SyncAccessCatalog $catalog): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $catalog();

        $this->info(__('installer.catalog_synced'));

        return self::SUCCESS;
    }
}
