<?php

/**
 * Fluent SQL query builder.
 *
 * Provides a chainable interface for building SELECT, UPDATE, DELETE and
 * aggregate queries against a single table. All values are bound via PDO
 * prepared statements; all field names are wrapped in backticks.
 */
class QueryBuilder
{
    /** @var string Target table name. */
    private string $table;

    /** @var string[] SELECT columns (defaults to *). */
    private array $selects = ['*'];

    /** @var array<int, array<string, mixed>> WHERE clause fragments. */
    private array $wheres = [];

    /** @var array<int, mixed> Bound parameter values. */
    private array $bindings = [];

    /** @var array<int, array{field: string, direction: string}> ORDER BY clauses. */
    private array $orders = [];

    /** @var int|null LIMIT value. */
    private ?int $limit = null;

    /** @var array<int, int> Stack of group-start positions in $wheres. */
    private array $groupStack = [];

    /** @var string[] Allowed comparison operators. */
    private const ALLOWED_OPERATORS = ['=', '!=', '<', '>', '<=', '>='];

    /**
     * @param string $table Table name to query.
     */
    public function __construct(string $table)
    {
        $this->table = $table;
    }

    /**
     * Specifies which columns to SELECT.
     *
     * @param string ...$fields Column names (without backticks).
     * @return static
     */
    public function select(string ...$fields): static
    {
        $this->selects = $fields;
        return $this;
    }

    /**
     * Adds a simple WHERE condition.
     *
     * @param string $field       Column name.
     * @param mixed  $value       Value to compare against.
     * @param string $operator    Comparison operator (default '=').
     * @param string $conjunction 'AND' or 'OR' (default 'AND').
     * @return static
     * @throws \InvalidArgumentException For unsupported operators.
     */
    public function where(string $field, mixed $value, string $operator = '=', string $conjunction = 'AND'): static
    {
        if (!in_array($operator, self::ALLOWED_OPERATORS, true)) {
            throw new \InvalidArgumentException("Unsupported operator: {$operator}");
        }
        $this->wheres[]    = ['type' => 'basic', 'conjunction' => $conjunction, 'sql' => "`{$field}` {$operator} ?"];
        $this->bindings[]  = $value;
        return $this;
    }

    /**
     * Adds a BETWEEN condition.
     *
     * @param string $field       Column name.
     * @param mixed  $start       Lower bound.
     * @param mixed  $end         Upper bound.
     * @param string $conjunction 'AND' or 'OR' (default 'AND').
     * @return static
     */
    public function whereBetween(string $field, mixed $start, mixed $end, string $conjunction = 'AND'): static
    {
        $this->wheres[]   = ['type' => 'basic', 'conjunction' => $conjunction, 'sql' => "`{$field}` BETWEEN ? AND ?"];
        $this->bindings[] = $start;
        $this->bindings[] = $end;
        return $this;
    }

    /**
     * Adds an IS NULL condition.
     *
     * @param string $field       Column name.
     * @param string $conjunction 'AND' or 'OR' (default 'AND').
     * @return static
     */
    public function whereNull(string $field, string $conjunction = 'AND'): static
    {
        $this->wheres[] = ['type' => 'basic', 'conjunction' => $conjunction, 'sql' => "`{$field}` IS NULL"];
        return $this;
    }

    /**
     * Adds an IS NOT NULL condition.
     *
     * @param string $field       Column name.
     * @param string $conjunction 'AND' or 'OR' (default 'AND').
     * @return static
     */
    public function whereNotNull(string $field, string $conjunction = 'AND'): static
    {
        $this->wheres[] = ['type' => 'basic', 'conjunction' => $conjunction, 'sql' => "`{$field}` IS NOT NULL"];
        return $this;
    }

    /**
     * Adds an IN (...) condition.
     *
     * @param string $field       Column name.
     * @param array  $values      Allowed values.
     * @param string $conjunction 'AND' or 'OR' (default 'AND').
     * @return static
     */
    public function whereIn(string $field, array $values, string $conjunction = 'AND'): static
    {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['type' => 'basic', 'conjunction' => $conjunction, 'sql' => "`{$field}` IN ({$placeholders})"];
        foreach ($values as $v) {
            $this->bindings[] = $v;
        }
        return $this;
    }

    /**
     * Adds a NOT IN (...) condition.
     *
     * @param string $field       Column name.
     * @param array  $values      Excluded values.
     * @param string $conjunction 'AND' or 'OR' (default 'AND').
     * @return static
     */
    public function whereNotIn(string $field, array $values, string $conjunction = 'AND'): static
    {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['type' => 'basic', 'conjunction' => $conjunction, 'sql' => "`{$field}` NOT IN ({$placeholders})"];
        foreach ($values as $v) {
            $this->bindings[] = $v;
        }
        return $this;
    }

    /**
     * Adds a raw WHERE fragment with explicit bindings.
     *
     * @param string $fragment    SQL fragment (use ? for placeholders).
     * @param array  $bindings    Values to bind.
     * @param string $conjunction 'AND' or 'OR' (default 'AND').
     * @return static
     */
    public function whereRaw(string $fragment, array $bindings = [], string $conjunction = 'AND'): static
    {
        $this->wheres[] = ['type' => 'basic', 'conjunction' => $conjunction, 'sql' => $fragment];
        foreach ($bindings as $b) {
            $this->bindings[] = $b;
        }
        return $this;
    }

    /**
     * Opens a parenthesised group of conditions.
     *
     * @param string $conjunction 'AND' or 'OR' connecting this group (default 'AND').
     * @return static
     */
    public function beginGroup(string $conjunction = 'AND'): static
    {
        $this->groupStack[] = count($this->wheres);
        $this->wheres[] = ['type' => 'group_open', 'conjunction' => $conjunction];
        return $this;
    }

    /**
     * Closes the most recently opened parenthesised group.
     *
     * @return static
     * @throws \RuntimeException If there is no matching beginGroup().
     */
    public function endGroup(): static
    {
        if (empty($this->groupStack)) {
            throw new \RuntimeException('endGroup() called without a matching beginGroup().');
        }
        array_pop($this->groupStack);
        $this->wheres[] = ['type' => 'group_close'];
        return $this;
    }

    /**
     * Adds an ORDER BY clause.
     *
     * @param string $field     Column name.
     * @param string $direction 'ASC' or 'DESC' (default 'ASC').
     * @return static
     */
    public function orderBy(string $field, string $direction = 'ASC'): static
    {
        $this->orders[] = ['field' => $field, 'direction' => strtoupper($direction)];
        return $this;
    }

    /**
     * Sets a LIMIT on the query.
     *
     * @param int $n Maximum number of rows to return.
     * @return static
     */
    public function limit(int $n): static
    {
        $this->limit = $n;
        return $this;
    }

    /**
     * Executes the built SELECT query and returns all matching rows.
     *
     * @return array<int, array<string, mixed>>
     */
    public function get(): array
    {
        [$sql, $bindings] = $this->buildSelect();
        return DB::query($sql, $bindings)->fetchAll();
    }

    /**
     * Executes the query and returns the first row, or null.
     *
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        $this->limit(1);
        [$sql, $bindings] = $this->buildSelect();
        $row = DB::query($sql, $bindings)->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Returns the count of rows matching the current WHERE conditions.
     *
     * @return int
     */
    public function count(): int
    {
        [$where, $bindings] = $this->buildWhere();
        $sql = "SELECT COUNT(*) FROM `{$this->table}`" . $where;
        return (int) DB::query($sql, $bindings)->fetchColumn();
    }

    /**
     * Deletes rows matching the current WHERE conditions.
     *
     * @return int Number of rows deleted.
     */
    public function delete(): int
    {
        [$where, $bindings] = $this->buildWhere();
        $sql  = "DELETE FROM `{$this->table}`" . $where;
        return DB::query($sql, $bindings)->rowCount();
    }

    /**
     * Updates rows matching the current WHERE conditions.
     *
     * @param array<string, mixed> $data Column/value pairs to update.
     * @return int Number of rows updated.
     */
    public function update(array $data): int
    {
        $sets     = implode(', ', array_map(fn($col) => "`{$col}` = ?", array_keys($data)));
        $values   = array_values($data);
        [$where, $whereBindings] = $this->buildWhere();
        $sql      = "UPDATE `{$this->table}` SET {$sets}" . $where;
        return DB::query($sql, [...$values, ...$whereBindings])->rowCount();
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Builds the full SELECT SQL and binding array.
     *
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function buildSelect(): array
    {
        $cols = implode(', ', array_map(
            fn($f) => $f === '*' ? '*' : "`{$f}`",
            $this->selects
        ));
        [$where, $bindings] = $this->buildWhere();
        $sql = "SELECT {$cols} FROM `{$this->table}`" . $where;

        if (!empty($this->orders)) {
            $orderParts = array_map(
                fn($o) => "`{$o['field']}` {$o['direction']}",
                $this->orders
            );
            $sql .= ' ORDER BY ' . implode(', ', $orderParts);
        }

        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        return [$sql, $bindings];
    }

    /**
     * Builds the WHERE clause string and collects bindings.
     *
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function buildWhere(): array
    {
        if (empty($this->wheres)) {
            return ['', $this->bindings];
        }

        $sql      = ' WHERE ';
        $first    = true;

        foreach ($this->wheres as $clause) {
            if ($clause['type'] === 'group_open') {
                if (!$first) {
                    $sql .= ' ' . $clause['conjunction'] . ' ';
                }
                $sql .= '(';
                $first = true;
                continue;
            }

            if ($clause['type'] === 'group_close') {
                $sql  .= ')';
                $first = false;
                continue;
            }

            if (!$first) {
                $sql .= ' ' . $clause['conjunction'] . ' ';
            }
            $sql  .= $clause['sql'];
            $first = false;
        }

        return [$sql, $this->bindings];
    }
}
