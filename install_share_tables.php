<?php
// install_share_tables.php
// Run this once (via CLI or browser) to create share_events and share_counts tables.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

try {
    $pdo = getPDO();
    $sql1 = "CREATE TABLE IF NOT EXISTS `share_events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `res_id` VARCHAR(128) NOT NULL,
  `visitor_id` VARCHAR(128) DEFAULT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `ua` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY (`res_id`),
  KEY (`visitor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $sql2 = "CREATE TABLE IF NOT EXISTS `share_counts` (
  `res_id` VARCHAR(128) NOT NULL,
  `total_shares` INT UNSIGNED NOT NULL DEFAULT 0,
  `unique_shares` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_updated` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`res_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $pdo->exec($sql1);
    $pdo->exec($sql2);
    echo "OK: Tables created\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
