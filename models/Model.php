<?php

/**
 * Abstract base model providing common CRUD helpers.
 *
 * Every concrete model must declare a static $table property and implement
 * getTable() and getFields(). All public methods automatically call DB::sync()
 * before executing queries to keep the schema up to date.
 */
abstract class Model
{
    /**
     * Returns the database table name for this model.
     *
     * @return string
     */
    abstract public function getTable(): string;

    /**
     * Returns the field definitions used for schema synchronisation.
     *
     * Each entry is an associative array with keys:
     * - name     (string)   column name
     * - type     (string)   MySQL type (e.g. 'VARCHAR', 'INT')
     * - length   (int|null) column length/precision
     * - nullable (bool)     whether the column allows NULL
     * - default  (mixed)    default value, or null for no default
     *
     * @return array<int, array<string, mixed>>
     */
    abstract public function getFields(): array;

    /**
     * Returns a fresh QueryBuilder scoped to this model's table.
     *
     * Uses late static binding so that subclasses inherit the correct table.
     *
     * @return QueryBuilder
     */
    public static function query(): QueryBuilder
    {
        $instance = new static();
        DB::sync($instance);
        return new QueryBuilder($instance->getTable());
    }

    /**
     * Fetches every row from the table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        DB::sync($this);
        return DB::query("SELECT * FROM `{$this->getTable()}`")->fetchAll();
    }

    /**
     * Fetches a single row by primary key.
     *
     * @param int $id Row ID.
     * @return array<string, mixed>|null Row data, or null if not found.
     */
    public function find(int $id): ?array
    {
        DB::sync($this);
        $stmt = DB::query("SELECT * FROM `{$this->getTable()}` WHERE `id` = ?", [$id]);
        $row  = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Inserts a new row and returns the new auto-increment ID.
     *
     * @param array<string, mixed> $data Column/value pairs to insert.
     * @return int The new row's primary key.
     */
    public function insert(array $data): int
    {
        DB::sync($this);
        $cols        = array_keys($data);
        $placeholders = array_fill(0, count($cols), '?');
        $sql = sprintf(
            "INSERT INTO `%s` (`%s`) VALUES (%s)",
            $this->getTable(),
            implode('`, `', $cols),
            implode(', ', $placeholders)
        );
        DB::query($sql, array_values($data));
        return (int) DB::connection()->lastInsertId();
    }

    /**
     * Updates a row identified by its primary key.
     *
     * @param int                  $id   Row ID.
     * @param array<string, mixed> $data Column/value pairs to update.
     * @return void
     */
    public function update(int $id, array $data): void
    {
        DB::sync($this);
        $sets = implode(', ', array_map(fn($col) => "`{$col}` = ?", array_keys($data)));
        $sql  = "UPDATE `{$this->getTable()}` SET {$sets} WHERE `id` = ?";
        DB::query($sql, [...array_values($data), $id]);
    }

    /**
     * Deletes a row by its primary key.
     *
     * @param int $id Row ID.
     * @return bool True if a row was deleted, false if the row did not exist.
     */
    public function delete(int $id): bool
    {
        DB::sync($this);
        $stmt = DB::query("DELETE FROM `{$this->getTable()}` WHERE `id` = ?", [$id]);
        return $stmt->rowCount() > 0;
    }
}
