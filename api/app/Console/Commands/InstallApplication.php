<?php

namespace App\Console\Commands;

use App\Actions\Access\BootstrapFirstSuperAdmin;
use App\Actions\Access\SyncAccessCatalog;
use App\Support\ApplicationMode;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Validation\ValidationException;

class InstallApplication extends Command
{
    use ConfirmableTrait;

    protected $signature = 'app:install {--force : Allow installation against a production database}';

    protected $description = 'Run outstanding migrations and securely provision the first administrator';

    public function handle(SyncAccessCatalog $catalog, BootstrapFirstSuperAdmin $provision): int
    {
        $key = config('app.key');
        if (! is_string($key) || $key === '') {
            $this->error(__('installer.key_required'));

            return self::FAILURE;
        }

        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $catalog();

        if (! ApplicationMode::current()->hasAccountAccess()) {
            $this->info(__('installer.public_only'));

            return self::SUCCESS;
        }

        if ($provision->exists()) {
            $this->info(__('installer.already_provisioned'));

            return self::SUCCESS;
        }

        if (! $this->input->isInteractive()) {
            $this->error(__('installer.interactive_required'));

            return self::FAILURE;
        }

        try {
            $administrator = $provision([
                'name' => trim((string) $this->ask(__('installer.name'))),
                'username' => $this->ask(__('installer.username')),
                'email' => $this->ask(__('installer.email')),
                'password' => $this->secret(__('installer.password'), false),
                'password_confirmation' => $this->secret(__('installer.password_confirmation'), false),
            ]);
        } catch (ValidationException $error) {
            foreach ($error->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $this->info(__($administrator === null ? 'installer.already_provisioned' : 'installer.created'));

        return self::SUCCESS;
    }
}
