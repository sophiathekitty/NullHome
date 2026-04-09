<?php

/**
 * Reboot service script.
 *
 * Intended to be run once on system startup (e.g. via @reboot in cron).
 * Bootstraps the application, synchronises the database schema, and performs
 * any startup tasks needed when the server restarts.
 */

define('APP_ROOT', dirname(__DIR__));

if (!file_exists(APP_ROOT . '/config.php')) {
    echo "[reboot] config.php not found — skipping.\n";
    exit(1);
}

require_once APP_ROOT . '/config.php';
require_once APP_ROOT . '/modules/db/DB.php';
require_once APP_ROOT . '/modules/db/DatabaseValidationService.php';

$result = DatabaseValidationService::validate();

if ($result['success']) {
    echo "[reboot] Database schema synchronised successfully.\n";
} else {
    echo "[reboot] Database sync error: " . $result['error'] . "\n";
    exit(1);
}
