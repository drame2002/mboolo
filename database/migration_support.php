<?php
// database/migration_support.php
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

$sql = "
CREATE TABLE IF NOT EXISTS `support_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `contact` VARCHAR(150) NOT NULL,
    `role` VARCHAR(50) DEFAULT 'visiteur',
    `subject` VARCHAR(191) NOT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('nouveau', 'en_cours', 'resolu') DEFAULT 'nouveau',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

$pdo->exec($sql);
echo "Migration support_requests OK\n";
