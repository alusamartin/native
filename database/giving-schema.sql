-- =====================================================================
--  Giving ledger — one uniform structure for M-Pesa and bank statements
--  Run with:  mysql -u root hillsoft_real < database/giving-schema.sql
--  Safe to run more than once (CREATE TABLE IF NOT EXISTS).
-- =====================================================================

-- Every uploaded statement file becomes one batch.
CREATE TABLE IF NOT EXISTS `giving_imports` (
  `id`            int(11)        NOT NULL AUTO_INCREMENT,
  `source`        varchar(20)    NOT NULL DEFAULT 'mpesa',
  `filename`      varchar(191)   NOT NULL DEFAULT '',
  `stored_file`   varchar(191)   NOT NULL DEFAULT '',
  `file_hash`     char(64)       NOT NULL DEFAULT '',
  `rows_detected` int(11)        NOT NULL DEFAULT 0,
  `rows_imported` int(11)        NOT NULL DEFAULT 0,
  `rows_duplicate` int(11)       NOT NULL DEFAULT 0,
  `total_amount`  decimal(14,2)  NOT NULL DEFAULT 0.00,
  `period_start`  date           DEFAULT NULL,
  `period_end`    date           DEFAULT NULL,
  `imported_by`   varchar(100)   NOT NULL DEFAULT '',
  `created_at`    datetime       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `source` (`source`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per money movement, whichever channel it came through.
CREATE TABLE IF NOT EXISTS `giving_transactions` (
  `id`          int(11)        NOT NULL AUTO_INCREMENT,
  `import_id`   int(11)        DEFAULT NULL,
  `pledge_id`   int(11)        DEFAULT NULL,
  `source`      varchar(20)    NOT NULL DEFAULT 'mpesa',
  `channel`     varchar(30)    NOT NULL DEFAULT '',
  `txn_date`    datetime       NOT NULL,
  `reference`   varchar(80)    NOT NULL DEFAULT '',
  `description` varchar(255)   NOT NULL DEFAULT '',
  `payer_name`  varchar(120)   NOT NULL DEFAULT '',
  `payer_phone` varchar(30)    NOT NULL DEFAULT '',
  `account_ref` varchar(80)    NOT NULL DEFAULT '',
  `amount`      decimal(14,2)  NOT NULL DEFAULT 0.00,
  `direction`   varchar(4)     NOT NULL DEFAULT 'in',
  `balance`     decimal(14,2)  DEFAULT NULL,
  `category`    varchar(40)    NOT NULL DEFAULT 'Uncategorised',
  `status`      varchar(20)    NOT NULL DEFAULT 'unreviewed',
  `fingerprint` char(64)       NOT NULL,
  `notes`       varchar(255)   NOT NULL DEFAULT '',
  `created_at`  datetime       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fingerprint` (`fingerprint`),
  KEY `txn_date` (`txn_date`),
  KEY `category` (`category`),
  KEY `source` (`source`),
  KEY `status` (`status`),
  KEY `import_id` (`import_id`),
  KEY `pledge_id` (`pledge_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Who created, edited, excluded, restored or deleted each ledger line. A
-- deleted line keeps its last snapshot here with the amount and the actor, so
-- money cannot leave the books without a trace.
CREATE TABLE IF NOT EXISTS `giving_audit` (
  `id`         int(11)       NOT NULL AUTO_INCREMENT,
  `txn_id`     int(11)       NOT NULL DEFAULT 0,
  `action`     varchar(20)   NOT NULL DEFAULT 'edited',
  `summary`    varchar(255)  NOT NULL DEFAULT '',
  `detail`     text          NULL,
  `amount`     decimal(14,2) DEFAULT NULL,
  `actor`      varchar(100)  NOT NULL DEFAULT '',
  `ip`         varchar(45)   NOT NULL DEFAULT '',
  `created_at` datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `txn_id` (`txn_id`),
  KEY `action` (`action`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Manual giving: a ledger line remembers the pledge it came from, so a pledge
-- that is put back to Pledged or Cancelled can take its money out of the
-- totals without the record being deleted (the line is marked excluded).
-- Safe to re-run: MariaDB supports IF NOT EXISTS on both statements.
ALTER TABLE `giving_transactions`
  ADD COLUMN IF NOT EXISTS `pledge_id` int(11) DEFAULT NULL AFTER `import_id`;
ALTER TABLE `giving_transactions`
  ADD KEY IF NOT EXISTS `pledge_id` (`pledge_id`);
