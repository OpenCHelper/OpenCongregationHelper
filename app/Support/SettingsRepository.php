<?php

namespace App\Support;

use Spatie\LaravelSettings\SettingsRepositories\DatabaseSettingsRepository;

/**
 * The settings stored in the database, read in a savepoint inside a transaction.
 *
 * Reading the settings can fail on purpose (e.g. before the migrations created the `settings` table, see
 * `User::rootUserId()` and `AppName`): on PostgreSQL a failed query aborts the whole transaction it runs in (e.g. a
 * migration), while the savepoint only rolls back the failed read.
 */
class SettingsRepository extends DatabaseSettingsRepository
{
    /**
     * @return array<string, mixed>
     */
    public function getPropertiesInGroup(string $group): array
    {
        $connection = $this->getBuilder()->getConnection();

        if ($connection->transactionLevel() === 0) {
            return parent::getPropertiesInGroup($group);
        }

        return $connection->transaction(fn (): array => parent::getPropertiesInGroup($group));
    }
}
