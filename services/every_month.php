<?php

/**
 * Every-month service script.
 *
 * Intended to be called once per month via cron:
 *   0 0 1 * * php /path/to/services/every_month.php
 *
 * Place monthly recurring tasks below.
 */

define('APP_ROOT', dirname(__DIR__));

if (!file_exists(APP_ROOT . '/config.php')) {
    exit(0);
}

require_once APP_ROOT . '/config.php';
require_once APP_ROOT . '/modules/db/DB.php';

// Monthly tasks go here.
