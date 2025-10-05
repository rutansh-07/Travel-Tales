<?php
// Minimal DB helper for mysqli with utf8mb4 and basic schema bootstrap

function db_get_connection() {
    // Disable mysqli exceptions to avoid fatals; handle errors manually
    if (function_exists('mysqli_report')) { @mysqli_report(MYSQLI_REPORT_OFF); }

    $host = '127.0.0.1';
    $user = 'root';
    $pass = '';
    $dbName = 'traveltales';

    // First try connecting directly to the target DB
    $mysqli = @new mysqli($host, $user, $pass, $dbName);
    if ($mysqli && !$mysqli->connect_errno) {
        $mysqli->set_charset('utf8mb4');
        return $mysqli;
    }

    // Connect without selecting DB, then create it if missing
    $bootstrap = @new mysqli($host, $user, $pass);
    if ($bootstrap && !$bootstrap->connect_errno) {
        $dbEsc = $bootstrap->real_escape_string($dbName);
        $bootstrap->query("CREATE DATABASE IF NOT EXISTS `{$dbEsc}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $bootstrap->close();

        $mysqli = @new mysqli($host, $user, $pass, $dbName);
        if ($mysqli && !$mysqli->connect_errno) {
            $mysqli->set_charset('utf8mb4');
            return $mysqli;
        }
    }

    http_response_code(500);
    die('Database connection failed.');
}

function db_ensure_schema(mysqli $db) {
    $db->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        mobile VARCHAR(30) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        event_date DATE NOT NULL,
        description TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}


