-- =====================================================================
--  Roles and rights for the church admin
--  Run with a privileged migration account, not the web runtime account:
--    mysql -u hillsoft_migrator -p hillsoft_real < database/roles-schema.sql
--  or:  php database/migrate.php
--  Safe to run more than once. The eight church roles are seeded by PHP
--  (database/migrate.php or database/seed-demo.php) so the permission list
--  lives in one place: includes/admin-auth.php.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `roles` (
  `id`          int(11)      NOT NULL AUTO_INCREMENT,
  `slug`        varchar(50)  NOT NULL,
  `name`        varchar(80)  NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `permissions` text         NOT NULL,
  `is_system`   tinyint(1)   NOT NULL DEFAULT 0,
  `created_at`  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per one-time permission addition already applied to existing roles.
-- The migration definitions live in includes/admin-auth.php. This table is what
-- stops a later deliberate removal from being silently re-added.
CREATE TABLE IF NOT EXISTS `role_permission_migrations` (
  `migration`  varchar(100) NOT NULL,
  `applied_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Append-only accountability trail for sign-ins, denied access, and role or
-- admin-account changes. Each row keeps the actor, route, time and any
-- before/after snapshots; the application only inserts here and never updates
-- or deletes a history entry.
CREATE TABLE IF NOT EXISTS `admin_audit` (
  `id`             bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id`       int(11)      DEFAULT NULL,
  `actor_name`     varchar(100) NOT NULL DEFAULT '',
  `actor_username` varchar(45)  NOT NULL DEFAULT '',
  `action`         varchar(50)  NOT NULL,
  `entity_type`    varchar(20)  NOT NULL,
  `entity_id`      int(11)      DEFAULT NULL,
  `entity_label`   varchar(190) NOT NULL DEFAULT '',
  `route`          varchar(190) NOT NULL DEFAULT '',
  `required_permission` varchar(80) NOT NULL DEFAULT '',
  `summary`        varchar(255) NOT NULL DEFAULT '',
  `before_json`    text         NULL,
  `after_json`     text         NULL,
  `ip`             varchar(45)  NOT NULL DEFAULT '',
  `created_at`     datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`),
  KEY `actor_id` (`actor_id`),
  KEY `entity` (`entity_type`, `entity_id`),
  KEY `action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `admin_audit`
  ADD COLUMN IF NOT EXISTS `route` varchar(190) NOT NULL DEFAULT '' AFTER `entity_label`,
  ADD COLUMN IF NOT EXISTS `required_permission` varchar(80) NOT NULL DEFAULT '' AFTER `route`;

-- Append-only is enforced by the database itself, including for direct SQL
-- clients. Signal an error before any UPDATE or DELETE can change a row.
DROP TRIGGER IF EXISTS `admin_audit_no_update`;
CREATE TRIGGER `admin_audit_no_update`
  BEFORE UPDATE ON `admin_audit`
  FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'admin_audit is append-only';

DROP TRIGGER IF EXISTS `admin_audit_no_delete`;
CREATE TRIGGER `admin_audit_no_delete`
  BEFORE DELETE ON `admin_audit`
  FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'admin_audit is append-only';

-- The web account can read a single status function without being granted
-- TRIGGER or any DDL rights on the audit table. 3 means both guards are present;
-- bit 1 is the update guard and bit 2 is the delete guard.
DROP FUNCTION IF EXISTS `admin_audit_guard_mask`;
CREATE DEFINER = CURRENT_USER FUNCTION `admin_audit_guard_mask`()
  RETURNS tinyint(1)
  READS SQL DATA
  SQL SECURITY DEFINER
  RETURN (
    SELECT COALESCE(SUM(CASE
      WHEN TRIGGER_NAME = 'admin_audit_no_update' AND EVENT_MANIPULATION = 'UPDATE' THEN 1
      WHEN TRIGGER_NAME = 'admin_audit_no_delete' AND EVENT_MANIPULATION = 'DELETE' THEN 2
      ELSE 0 END), 0)
    FROM information_schema.TRIGGERS
    WHERE TRIGGER_SCHEMA = DATABASE()
      AND EVENT_OBJECT_TABLE = 'admin_audit'
  );

-- One role per admin account. NULL means "no role yet": that account can sign
-- in but sees only the "ask an administrator" page.
ALTER TABLE `table_admin`
  ADD COLUMN IF NOT EXISTS `role_id` int(11) DEFAULT NULL AFTER `password`;
ALTER TABLE `table_admin`
  ADD KEY IF NOT EXISTS `role_id` (`role_id`);
ALTER TABLE `table_admin`
  ADD COLUMN IF NOT EXISTS `session_version` int(10) unsigned NOT NULL DEFAULT 1;
ALTER TABLE `table_admin`
  ADD COLUMN IF NOT EXISTS `mfa_secret` varchar(64) NULL AFTER `password`,
  ADD COLUMN IF NOT EXISTS `mfa_enabled` tinyint(1) NOT NULL DEFAULT 0 AFTER `mfa_secret`,
  ADD COLUMN IF NOT EXISTS `mfa_enrolled_at` datetime NULL AFTER `mfa_enabled`,
  ADD COLUMN IF NOT EXISTS `mfa_last_step` bigint unsigned NULL AFTER `mfa_enrolled_at`;
