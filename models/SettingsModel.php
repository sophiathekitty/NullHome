<?php

require_once APP_ROOT . '/models/Model.php';
require_once APP_ROOT . '/modules/db/QueryBuilder.php';

/**
 * Settings model — stores application key/value configuration in the database.
 *
 * Table: settings
 * Columns: id (PK), key VARCHAR(100) NOT NULL, value TEXT NULL
 */
class SettingsModel extends Model
{
    /**
     * Returns the database table name.
     *
     * @return string
     */
    public function getTable(): string
    {
        return 'settings';
    }

    /**
     * Returns the field definitions for schema synchronisation.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFields(): array
    {
        return [
            [
                'name'     => 'key',
                'type'     => 'VARCHAR',
                'length'   => 100,
                'nullable' => false,
                'default'  => null,
            ],
            [
                'name'     => 'value',
                'type'     => 'TEXT',
                'length'   => null,
                'nullable' => true,
                'default'  => null,
            ],
        ];
    }

    /**
     * Retrieves a setting value by its key.
     *
     * @param string $key Setting key.
     * @return string|null The value, or null if not set.
     */
    public function get(string $key): ?string
    {
        DB::sync($this);
        $stmt = DB::query(
            "SELECT `value` FROM `{$this->getTable()}` WHERE `key` = ? LIMIT 1",
            [$key]
        );
        $row = $stmt->fetch();
        return $row !== false ? $row['value'] : null;
    }

    /**
     * Inserts or updates a setting by key (upsert).
     *
     * @param string $key   Setting key.
     * @param string $value Setting value.
     * @return void
     */
    public function set(string $key, string $value): void
    {
        DB::sync($this);
        DB::query(
            "INSERT INTO `{$this->getTable()}` (`key`, `value`) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
            [$key, $value]
        );
    }
}
