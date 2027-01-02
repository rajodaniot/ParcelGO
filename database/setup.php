<?php
define('SKIP_DB_SELECT', true);
require_once __DIR__ . '/../app/config/db.php';

mysqli_set_charset($conn, 'utf8mb4');

$sqlDb = "CREATE DATABASE IF NOT EXISTS `" . $db . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
if (!mysqli_query($conn, $sqlDb)) {
    die("Ralat cipta database: " . mysqli_error($conn));
}
echo "Database '" . $db . "' sedia.<br>";

if (!mysqli_select_db($conn, $db)) {
    die("Gagal pilih database: " . mysqli_error($conn));
}
$tables = [
    "user" => "CREATE TABLE IF NOT EXISTS `user` (
        `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `username` VARCHAR(50) NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `fullname` VARCHAR(100) NOT NULL,
        `matric_staff_id` VARCHAR(20) NOT NULL,
        `phone_no` VARCHAR(15) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `gender` VARCHAR(10) NOT NULL,
        `role` VARCHAR(10) NOT NULL,
        PRIMARY KEY (`user_id`),
        UNIQUE (`username`),
        UNIQUE (`matric_staff_id`),
        UNIQUE (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    "storage_location" => "CREATE TABLE IF NOT EXISTS `storage_location` (
        `location_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `rack_no` VARCHAR(10) NOT NULL,
        `layer` INT NOT NULL,
        PRIMARY KEY (`location_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    "parcel" => "CREATE TABLE IF NOT EXISTS `parcel` (
        `parcel_no` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `tracking_no` VARCHAR(50) NOT NULL,
        `recipient_name` VARCHAR(100) NOT NULL,
        `size` VARCHAR(10) NOT NULL,
        `colour` VARCHAR(30) DEFAULT NULL,
        `arrival_date` DATE NOT NULL,
        `status` VARCHAR(20) NOT NULL,
        `location_id` INT UNSIGNED DEFAULT NULL,
        `user_id` INT UNSIGNED DEFAULT NULL,
        `collector_id` VARCHAR(20) DEFAULT NULL,
        `collected_at` DATETIME DEFAULT NULL,
        PRIMARY KEY (`parcel_no`),
        UNIQUE (`tracking_no`),
        CONSTRAINT `fk_parcel_location` FOREIGN KEY (`location_id`) REFERENCES `storage_location`(`location_id`) ON UPDATE CASCADE ON DELETE SET NULL,
        CONSTRAINT `fk_parcel_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`) ON UPDATE CASCADE ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    "collection" => "CREATE TABLE IF NOT EXISTS `collection` (
        `collection_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `parcel_no` INT UNSIGNED NOT NULL,
        `user_id` INT UNSIGNED NOT NULL,
        `collection_date` DATETIME NOT NULL,
        PRIMARY KEY (`collection_id`),
        UNIQUE (`parcel_no`),
        CONSTRAINT `fk_collection_parcel` FOREIGN KEY (`parcel_no`) REFERENCES `parcel`(`parcel_no`) ON UPDATE CASCADE ON DELETE RESTRICT,
        CONSTRAINT `fk_collection_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`) ON UPDATE CASCADE ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    "payment" => "CREATE TABLE IF NOT EXISTS `payment` (
        `payment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `parcel_no` INT UNSIGNED NOT NULL,
        `user_id` INT UNSIGNED NOT NULL,
        `status` VARCHAR(10) NOT NULL DEFAULT 'Unpaid',
        `amount` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
        `payment_date` DATETIME DEFAULT NULL,
        PRIMARY KEY (`payment_id`),
        UNIQUE (`parcel_no`),
        CONSTRAINT `fk_payment_parcel` FOREIGN KEY (`parcel_no`) REFERENCES `parcel`(`parcel_no`) ON UPDATE CASCADE ON DELETE RESTRICT,
        CONSTRAINT `fk_payment_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`) ON UPDATE CASCADE ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    "password_reset" => "CREATE TABLE IF NOT EXISTS `password_reset` (
        `reset_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED NOT NULL,
        `token` VARCHAR(255) NOT NULL,
        `date_request` DATETIME NOT NULL,
        `date_expire` DATETIME NOT NULL,
        `used_token` TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (`reset_id`),
        UNIQUE (`token`),
        CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`) ON UPDATE CASCADE ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    "audit_log" => "CREATE TABLE IF NOT EXISTS `audit_log` (
        `log_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED DEFAULT NULL,
        `action` VARCHAR(40) DEFAULT NULL,
        `description` VARCHAR(255) NOT NULL,
        `date_recorded` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`log_id`),
        CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`) ON UPDATE CASCADE ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
];

foreach ($tables as $name => $query) {
    if (mysqli_query($conn, $query)) {
        echo "Table '$name' berjaya dicipta.<br>";
    } else {
        echo "Ralat table '$name': " . mysqli_error($conn) . "<br>";
    }
}

mysqli_close($conn);
?>