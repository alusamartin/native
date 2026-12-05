-- One-time backup codes for two-step verification.
--
-- Run once on an existing database:
--   mysql -u root hillsoft_real < database/mfa-backup-codes.sql
--
-- Only password hashes are stored. A row is consumed by setting used_at; no
-- plaintext backup code is ever written to the database.
-- The web runtime account also needs SELECT, INSERT, UPDATE and DELETE on
-- this table; database/migrate.php refreshes runtime grants automatically.

CREATE TABLE IF NOT EXISTS `admin_mfa_backup_codes` (
    `id`         bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `admin_id`   int(11)      NOT NULL,
    `code_hash`  varchar(255) NOT NULL,
    `used_at`    datetime     NULL DEFAULT NULL,
    `created_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `admin_unused` (`admin_id`, `used_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
