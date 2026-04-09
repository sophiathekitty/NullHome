<?php

/**
 * PHPUnit bootstrap file.
 *
 * Loaded before any tests run. Sets up constants and loads shared test helpers.
 */

require_once __DIR__ . '/../config.test.php';
require_once APP_ROOT . '/modules/db/DB.php';
require_once APP_ROOT . '/modules/db/DatabaseValidationService.php';
require_once APP_ROOT . '/models/Model.php';
require_once APP_ROOT . '/modules/db/QueryBuilder.php';
require_once APP_ROOT . '/models/SettingsModel.php';
require_once __DIR__ . '/BaseTestCase.php';
