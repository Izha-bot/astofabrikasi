<?php
/**
 * ASTO FABRIKASI - Centralized Database & Bootstrap Bridge (includes/db_connect.php)
 */

require_once dirname(__DIR__) . '/app/core/Bootstrap.php';

if (!defined('DB_ACCESS')) {
    define('DB_ACCESS', true);
}

require_once dirname(__DIR__) . '/app/config/database.php';

$conn = get_db_connection();
