<?php

/**
 * Every-minute service script.
 *
 * Intended to be called once per minute via cron:
 *   * * * * * php /path/to/services/every_minute.php
 *
 * Place per-minute recurring tasks below.
 */

define('APP_ROOT', dirname(__DIR__));

if (!file_exists(APP_ROOT . '/config.php')) {
    exit(0);
}

require_once APP_ROOT . '/config.php';
require_once APP_ROOT . '/modules/db/DB.php';

// Per-minute tasks go here.
