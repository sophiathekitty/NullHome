<?php

/**
 * Every-hour service script.
 *
 * Intended to be called once per hour via cron:
 *   0 * * * * php /path/to/services/every_hour.php
 *
 * Place hourly recurring tasks below.
 */

define('APP_ROOT', dirname(__DIR__));

if (!file_exists(APP_ROOT . '/config.php')) {
    exit(0);
}

require_once APP_ROOT . '/config.php';
require_once APP_ROOT . '/modules/db/DB.php';

// Hourly tasks go here.
