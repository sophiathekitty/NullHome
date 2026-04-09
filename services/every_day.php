<?php

/**
 * Every-day service script.
 *
 * Intended to be called once per day via cron:
 *   0 0 * * * php /path/to/services/every_day.php
 *
 * Place daily recurring tasks below.
 */

define('APP_ROOT', dirname(__DIR__));

if (!file_exists(APP_ROOT . '/config.php')) {
    exit(0);
}

require_once APP_ROOT . '/config.php';
require_once APP_ROOT . '/modules/db/DB.php';

// Daily tasks go here.
