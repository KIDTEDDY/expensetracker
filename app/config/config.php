<?php

define('APP_NAME', 'Expense Tracker');

$baseUrl = getenv('BASE_URL');

define(
    'BASE_URL',
    $baseUrl !== false ? rtrim($baseUrl, '/') : '/expensetracker/public'
);

define('ROOT_PATH', dirname(__DIR__, 2));

date_default_timezone_set('Africa/Addis_Ababa');

// Load database configuration
require_once ROOT_PATH . '/app/config/database.php';

// Load session configuration
require_once ROOT_PATH . '/app/config/session.php';

// Load helper functions
require_once ROOT_PATH . '/app/helpers/functions.php';
