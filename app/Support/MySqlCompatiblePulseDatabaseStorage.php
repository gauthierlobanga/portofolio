<?php

namespace App\Support;

use Laravel\Pulse\Storage\DatabaseStorage;

class MySqlCompatiblePulseDatabaseStorage extends DatabaseStorage
{
    protected function requiresManualKeyHash(): bool
    {
        return $this->connection()->getDriverName() === 'mysql'
            || parent::requiresManualKeyHash();
    }
}
