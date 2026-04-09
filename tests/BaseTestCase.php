<?php

use PHPUnit\Framework\TestCase;

/**
 * Base test case for all NullHome PHPUnit tests.
 *
 * Provides database lifecycle management (create/drop test DB) and shared
 * assertion helpers.
 */
abstract class BaseTestCase extends TestCase
{
    /**
     * Creates the test database and runs DatabaseValidationService before the
     * first test in the class runs.
     *
     * @return void
     * @throws \RuntimeException If database validation fails.
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // Create DB without specifying a dbname so we can CREATE DATABASE.
        $rawDsn = sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET);
        $pdo    = new PDO($rawDsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $result = DatabaseValidationService::validate();

        if (!$result['success']) {
            throw new \RuntimeException(
                'DatabaseValidationService::validate() failed: ' . $result['error']
            );
        }
    }

    /**
     * Drops the test database and resets the DB singleton after the last test
     * in the class completes.
     *
     * @return void
     */
    public static function tearDownAfterClass(): void
    {
        try {
            DB::query("DROP DATABASE IF EXISTS `" . DB_NAME . "`");
        } catch (\Throwable) {
            // Best-effort cleanup.
        }

        // Reset the PDO singleton via reflection.
        $ref = new \ReflectionClass(DB::class);
        $prop = $ref->getProperty('pdo');
        $prop->setAccessible(true);
        $prop->setValue(null, null);

        parent::tearDownAfterClass();
    }

    /**
     * Asserts that a table with the given name exists in the current database.
     *
     * @param string $tableName Table name to check.
     * @return void
     */
    protected function assertTableExists(string $tableName): void
    {
        $stmt = DB::query(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?",
            [$tableName]
        );
        $this->assertSame(1, (int) $stmt->fetchColumn(), "Table '{$tableName}' does not exist.");
    }
}
