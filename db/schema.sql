-- DB schema for social proof (share logging)
-- Run this SQL once in your `eid_quiz` database (via phpMyAdmin or mysql CLI)

CREATE TABLE IF NOT EXISTS `share_events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `res_id` VARCHAR(128) NOT NULL,
  `visitor_id` VARCHAR(128) DEFAULT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `ua` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY (`res_id`),
  KEY (`visitor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `share_counts` (
  `res_id` VARCHAR(128) NOT NULL,
  `total_shares` INT UNSIGNED NOT NULL DEFAULT 0,
  `unique_shares` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_updated` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`res_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional: initialize share_counts for existing results
-- INSERT INTO share_counts (res_id) SELECT id FROM results WHERE id NOT IN (SELECT res_id FROM share_counts);
/*
  db/schema.sql – creates MySQL database, table, and populates >500 result rows.
  Place this file under c:/xampp/htdocs/site/db/schema.sql
*/
CREATE DATABASE IF NOT EXISTS eid_quiz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eid_quiz;

CREATE TABLE IF NOT EXISTS results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    min_point INT NOT NULL,
    max_point INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    hashtag VARCHAR(100) NOT NULL,
    image_file VARCHAR(255) NOT NULL,
    country_code VARCHAR(10) NOT NULL DEFAULT 'GLOBAL'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER ;;
CREATE PROCEDURE populate_results()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE minP INT DEFAULT 0;
    DECLARE maxP INT DEFAULT 4;
    WHILE i <= 550 DO
        INSERT INTO results (min_point, max_point, title, description, hashtag, image_file)
        VALUES (
            minP,
            maxP,
            CONCAT('Result #', i, ' – হাসি ও মজা'),
            CONCAT('আপনি এই রেজাল্টটি পেয়েছেন কারণ আপনার পয়েন্ট ', minP, '-', maxP, '. আপনার হাসি অন্যদের তুলনায় আলাদা!'),
            CONCAT('#Result', i),
            CONCAT('result_', i, '.jpg')
        );
        SET i   = i + 1;
        SET minP = minP + 4;
        SET maxP = maxP + 4;
    END WHILE;
END;;
DELIMITER ;;
CALL populate_results();
DROP PROCEDURE IF EXISTS populate_results;
