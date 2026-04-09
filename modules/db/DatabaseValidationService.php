<?php

/**
 * Database validation service.
 *
 * Registers all application models, runs DB::sync() on each, and executes
 * post-sync migrations such as unique indexes and seed rows.
 */
class DatabaseValidationService
{
    /**
     * Validates and synchronises all registered model tables.
     *
     * @return array{
     *     success: bool,
     *     results: list<array{model: string, table: string, status: string}>,
     *     error: string|null
     * }
     */
    public static function validate(): array
    {
        $models = [
            'SettingsModel' => APP_ROOT . '/models/SettingsModel.php',
        ];

        $results = [];
        $globalError = null;

        // Ensure base classes are loaded
        require_once APP_ROOT . '/modules/db/DB.php';
        require_once APP_ROOT . '/models/Model.php';
        require_once APP_ROOT . '/modules/db/QueryBuilder.php';

        foreach ($models as $modelClass => $modelFile) {
            if (!file_exists($modelFile)) {
                $results[] = [
                    'model'  => $modelClass,
                    'table'  => '?',
                    'status' => 'error: model file not found',
                ];
                $globalError = 'One or more model files are missing.';
                continue;
            }

            require_once $modelFile;

            try {
                /** @var object $instance */
                $instance = new $modelClass();
                DB::sync($instance);
                $results[] = [
                    'model'  => $modelClass,
                    'table'  => $instance->getTable(),
                    'status' => 'ok',
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'model'  => $modelClass,
                    'table'  => '?',
                    'status' => 'error: ' . $e->getMessage(),
                ];
                $globalError = $e->getMessage();
            }
        }

        // ── Post-sync migrations ──────────────────────────────────────────────

        try {
            self::ensureUniqueIndex('settings', 'key');
        } catch (\Throwable $e) {
            $globalError = $globalError ?? $e->getMessage();
        }

        return [
            'success' => $globalError === null,
            'results' => $results,
            'error'   => $globalError,
        ];
    }

    /**
     * Adds a unique index on the given column if one does not already exist.
     *
     * @param string $table  Table name.
     * @param string $column Column name.
     * @return void
     * @throws \PDOException On query failure.
     */
    private static function ensureUniqueIndex(string $table, string $column): void
    {
        $pdo = DB::connection();

        // Check whether any unique index already covers this column
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name   = ?
               AND column_name  = ?
               AND non_unique   = 0"
        );
        $stmt->execute([$table, $column]);

        if ((int) $stmt->fetchColumn() === 0) {
            $pdo->exec(
                "ALTER TABLE `{$table}` ADD UNIQUE INDEX `uq_{$table}_{$column}` (`{$column}`)"
            );
        }
    }
}
