<?php

namespace App\Console\Commands;

use App\Actions\Access\BootstrapFirstSuperAdmin;
use App\Actions\Access\SyncAccessCatalog;
use App\Support\ApplicationMode;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Database\Connection;
use Illuminate\Database\LostConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDO;
use PDOException;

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

        if (! $this->prepareDatabase($catalog)) {
            return self::FAILURE;
        }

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

    private function prepareDatabase(SyncAccessCatalog $catalog): bool
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql') {
            return $this->migrateAndSync($catalog);
        }

        $name = $connection->getNameWithReadWriteType();
        if ($connection->hasDirectConnection() && ! str_contains($name, '::')) {
            $name .= '::direct';
            $connection = DB::connection($name);
        }

        try {
            $pdo = $connection->getPdo();
            $schema = $pdo->query('SELECT IF(@@lower_case_table_names = 0, DATABASE(), LOWER(DATABASE()))');
            $database = $schema === false ? null : $schema->fetchColumn();
            if (! is_string($database) || $database === '') {
                $this->error(__('installer.database_unavailable'));

                return false;
            }

            $lock = substr('starter-kit:install:'.hash('sha256', $database), 0, 64);
            $acquired = $this->lockResult($pdo, 'SELECT GET_LOCK(?, 30)', $lock);
        } catch (PDOException) {
            $this->error(__('installer.database_unavailable'));

            return false;
        }

        if ((int) $acquired !== 1) {
            $this->error(__($acquired === null ? 'installer.database_unavailable' : 'installer.database_busy'));

            return false;
        }

        // MySQL DDL commits transactions, but the advisory lock belongs to the connection.
        // Never let a retry continue migrations on a session that does not own that lock.
        $connection->useWriteConnectionWhenReading();
        $connection->setReconnector(static fn () => throw new LostConnectionException(__('installer.database_unavailable')));

        try {
            $prepared = DB::usingConnection($name, fn (): bool => $this->migrateAndSync($catalog));
        } catch (LostConnectionException) {
            $this->error(__('installer.database_unavailable'));

            return false;
        } finally {
            $connection->useWriteConnectionWhenReading(false);
            $connection->setReconnector(static function (Connection $original): void {
                $original->setPdo(DB::reconnect($original->getNameWithReadWriteType())->getRawPdo());
            });

            try {
                $released = $this->lockResult($pdo, 'SELECT RELEASE_LOCK(?)', $lock);
            } catch (PDOException) {
                $released = null;
            }
        }

        if ((int) $released !== 1) {
            $this->error(__('installer.database_unavailable'));

            return false;
        }

        return $prepared;
    }

    private function migrateAndSync(SyncAccessCatalog $catalog): bool
    {
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return false;
        }

        $catalog();

        return true;
    }

    private function lockResult(PDO $pdo, string $query, string $name): mixed
    {
        $statement = $pdo->prepare($query);

        return $statement !== false && $statement->execute([$name]) ? $statement->fetchColumn() : null;
    }
}
