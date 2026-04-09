<?php

/**
 * PDO singleton with lazy initialisation and schema synchronisation.
 *
 * All database access in the application goes through this class.
 * The connection is created once per PHP process and reused on every call.
 */
class DB
{
    /** @var \PDO|null Shared PDO instance. */
    private static ?\PDO $pdo = null;

    /**
     * Returns the shared PDO connection, creating it on first call.
     *
     * @return \PDO
     * @throws \RuntimeException If the connection cannot be established.
     */
    public static function connection(): \PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_NAME,
                DB_CHARSET
            );

            self::$pdo = new \PDO($dsn, DB_USER, DB_PASS, [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$pdo;
    }

    /**
     * Prepares and executes a SQL statement, returning the statement handle.
     *
     * @param string $sql    SQL query (may contain named or positional placeholders).
     * @param array  $params Values to bind to the placeholders.
     * @return \PDOStatement
     * @throws \PDOException On query failure.
     */
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Synchronises the database table for the given model.
     *
     * Creates the table if it does not exist, or adds/modifies columns
     * to match the model's field definitions. This method is idempotent.
     *
     * @param object $model A model instance that implements getTable() and getFields().
     * @return void
     * @throws \RuntimeException If the sync operation fails.
     */
    public static function sync(object $model): void
    {
        $table  = $model->getTable();
        $fields = $model->getFields();
        $pdo    = self::connection();

        // Check whether the table exists
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?"
        );
        $stmt->execute([$table]);
        $exists = (int) $stmt->fetchColumn() > 0;

        if (!$exists) {
            self::createTable($table, $fields);
            return;
        }

        // Table exists — check each field
        foreach ($fields as $field) {
            $colStmt = $pdo->prepare(
                "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
                 FROM information_schema.columns
                 WHERE table_schema = DATABASE()
                   AND table_name   = ?
                   AND column_name  = ?"
            );
            $colStmt->execute([$table, $field['name']]);
            $existing = $colStmt->fetch();

            if (!$existing) {
                // Column missing — add it
                $def = self::buildColumnDef($field);
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN {$def}");
            } else {
                // Column exists — check if definition has changed
                $expectedType = self::buildColumnType($field);
                $currentType  = strtolower($existing['COLUMN_TYPE']);

                $expectedNullable = $field['nullable'] ? 'YES' : 'NO';
                $nullableChanged  = $existing['IS_NULLABLE'] !== $expectedNullable;

                $typeChanged = stripos($currentType, strtolower($expectedType)) === false;

                if ($typeChanged || $nullableChanged) {
                    $def = self::buildColumnDef($field);
                    $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN {$def}");
                }
            }
        }
    }

    /**
     * Creates a new table with the given field definitions.
     *
     * Always includes an auto-increment primary key column named `id`.
     * Uses ENGINE=InnoDB DEFAULT CHARSET=utf8mb4.
     *
     * @param string $table  Table name.
     * @param array  $fields Array of field definition arrays.
     * @return void
     */
    private static function createTable(string $table, array $fields): void
    {
        $cols = ['`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY'];

        foreach ($fields as $field) {
            $cols[] = self::buildColumnDef($field);
        }

        $sql = sprintf(
            "CREATE TABLE `%s` (\n    %s\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            $table,
            implode(",\n    ", $cols)
        );

        self::connection()->exec($sql);
    }

    /**
     * Builds the full column definition string for a field.
     *
     * @param array $field Field definition array.
     * @return string SQL column definition fragment.
     */
    private static function buildColumnDef(array $field): string
    {
        $def = '`' . $field['name'] . '` ' . self::buildColumnType($field);

        if (!$field['nullable']) {
            $def .= ' NOT NULL';
        } else {
            $def .= ' NULL';
        }

        if (array_key_exists('default', $field) && $field['default'] !== null) {
            $def .= ' DEFAULT ' . self::formatDefault($field['default']);
        }

        return $def;
    }

    /**
     * Builds the MySQL type string (e.g. VARCHAR(100)) for a field.
     *
     * @param array $field Field definition array.
     * @return string MySQL type string.
     */
    private static function buildColumnType(array $field): string
    {
        $type = strtoupper($field['type']);
        if (!empty($field['length'])) {
            $type .= '(' . $field['length'] . ')';
        }
        return $type;
    }

    /**
     * Formats a default value for use in a DDL statement.
     *
     * SQL keywords are emitted unquoted; all other values are single-quoted.
     *
     * @param mixed $value The default value.
     * @return string Formatted default value fragment.
     */
    private static function formatDefault(mixed $value): string
    {
        $keywords = ['CURRENT_TIMESTAMP', 'NOW()', 'NULL', 'TRUE', 'FALSE'];
        if (in_array(strtoupper((string) $value), $keywords, true)) {
            return strtoupper((string) $value);
        }
        return "'" . addslashes((string) $value) . "'";
    }
}
