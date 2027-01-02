<?php
require_once __DIR__ . '/config.php';

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Sambungan MySQL gagal: " . mysqli_connect_error());
}

if (!defined('SKIP_DB_SELECT') || !SKIP_DB_SELECT) {
    if (!mysqli_select_db($conn, DB_NAME)) {
        die("Database '" . DB_NAME . "' belum wujud: " . mysqli_error($conn));
    }
}