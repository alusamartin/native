-- Client billing: quotes, invoices and receipts for church website work.
--
-- Run once, as the privileged migration account. Pass the client charset too,
-- or a Windows mysql client mangles the · and – characters in the seed text:
--   mysql -u root --default-character-set=utf8mb4 hillsoft_real < database/billing-schema.sql
--
-- The admin panel connects as hillsoft_app, which only holds per-table DML
-- grants. After installing, grant the same rights on the new tables:
--   GRANT SELECT, INSERT, UPDATE, DELETE ON hillsoft_real.billing_tiers            TO 'hillsoft_app'@'127.0.0.1';
--   (repeat for billing_addons, billing_settings, billing_documents, billing_document_items,
--    billing_document_emails)
--
-- The admin panel normally connects with a DML-only account, which cannot
-- create tables, so this file — not a page load — is the real install path.
-- Re-running it is safe: every statement is IF NOT EXISTS and every seed uses
-- INSERT IGNORE.

CREATE TABLE IF NOT EXISTS billing_tiers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tier_key VARCHAR(40) NOT NULL,
    name VARCHAR(80) NOT NULL,
    tagline VARCHAR(190) NOT NULL DEFAULT '',
    audience VARCHAR(190) NOT NULL DEFAULT '',
    build_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    monthly_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    includes TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_billing_tier (tier_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_addons (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    addon_key VARCHAR(40) NOT NULL,
    label VARCHAR(120) NOT NULL,
    price DECIMAL(14,2) NOT NULL DEFAULT 0,
    monthly_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    unit VARCHAR(20) NOT NULL DEFAULT 'one-off',
    help VARCHAR(255) NOT NULL DEFAULT '',
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_billing_addon (addon_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_settings (
    id TINYINT UNSIGNED NOT NULL,
    issuer_name VARCHAR(120) NOT NULL DEFAULT '',
    issuer_tagline VARCHAR(190) NOT NULL DEFAULT '',
    issuer_email VARCHAR(190) NOT NULL DEFAULT '',
    issuer_phone VARCHAR(40) NOT NULL DEFAULT '',
    issuer_address VARCHAR(255) NOT NULL DEFAULT '',
    currency VARCHAR(8) NOT NULL DEFAULT 'KES',
    vat_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
    deposit_percent DECIMAL(5,2) NOT NULL DEFAULT 50,
    validity_days INT NOT NULL DEFAULT 30,
    quote_terms TEXT NULL,
    invoice_terms TEXT NULL,
    receipt_note TEXT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Retirement keeps the tables and files in place but closes the module.
ALTER TABLE billing_settings
    ADD COLUMN IF NOT EXISTS module_enabled TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS retired_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS retired_by VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS retirement_reason VARCHAR(255) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS billing_documents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    doc_type VARCHAR(12) NOT NULL DEFAULT 'quote',
    reference VARCHAR(32) NOT NULL,
    parent_id INT UNSIGNED NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    church_name VARCHAR(150) NOT NULL,
    contact_name VARCHAR(120) NOT NULL DEFAULT '',
    contact_email VARCHAR(190) NOT NULL DEFAULT '',
    contact_phone VARCHAR(40) NOT NULL DEFAULT '',
    church_location VARCHAR(120) NOT NULL DEFAULT '',
    congregation_size INT NOT NULL DEFAULT 0,
    monthly_giving DECIMAL(14,2) NOT NULL DEFAULT 0,
    tier_key VARCHAR(40) NOT NULL DEFAULT '',
    tier_name VARCHAR(80) NOT NULL DEFAULT '',
    complexity_score INT NOT NULL DEFAULT 0,
    features TEXT NULL,
    build_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    maintenance_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    maintenance_months INT NOT NULL DEFAULT 12,
    subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    vat_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
    vat_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    total DECIMAL(14,2) NOT NULL DEFAULT 0,
    deposit_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    amount_paid DECIMAL(14,2) NOT NULL DEFAULT 0,
    issue_date DATE NULL,
    valid_until DATE NULL,
    notes TEXT NULL,
    terms TEXT NULL,
    payment_method VARCHAR(40) NOT NULL DEFAULT '',
    payment_reference VARCHAR(80) NOT NULL DEFAULT '',
    paid_at DATETIME NULL,
    void_reason VARCHAR(255) NOT NULL DEFAULT '',
    voided_at DATETIME NULL,
    voided_by VARCHAR(100) NOT NULL DEFAULT '',
    created_by VARCHAR(100) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_billing_reference (reference),
    KEY idx_billing_type_status (doc_type, status),
    KEY idx_billing_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_document_emails (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    document_id INT UNSIGNED NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(190) NOT NULL DEFAULT '',
    attachment VARCHAR(120) NOT NULL DEFAULT '',
    sent_by VARCHAR(100) NOT NULL DEFAULT '',
    sent_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_billing_email_doc (document_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_document_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    document_id INT UNSIGNED NOT NULL,
    kind VARCHAR(20) NOT NULL DEFAULT 'addon',
    item_key VARCHAR(40) NOT NULL DEFAULT '',
    label VARCHAR(190) NOT NULL,
    detail VARCHAR(255) NOT NULL DEFAULT '',
    qty DECIMAL(8,2) NOT NULL DEFAULT 1,
    unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
    amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    monthly_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_billing_item_doc (document_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO billing_tiers
    (tier_key, name, tagline, audience, build_fee, monthly_fee, includes, sort_order)
VALUES
('foundation', 'Foundation',
 'A clear, well-kept presence for a smaller congregation',
 'Up to 150 members · monthly giving under KES 150,000',
 65000.00, 3500.00,
 'Eight core pages, written and filled in with you\nSermon archive with audio and notes\nEvents, calendar and RSVPs\nPhoto gallery and ministries\nPrayer, contact and plan-your-visit forms\nGiving page with your M-Pesa till or paybill\nHosting, SSL and weekly backups for the first year\nOne admin account and a walkthrough call\n30 days of fixes after launch',
 1),
('growth', 'Growth',
 'The full church office, for a congregation that is growing',
 '150–500 members · monthly giving KES 150,000–500,000',
 140000.00, 7500.00,
 'Everything in Foundation\nGiving ledger with M-Pesa and bank statement import\nPledges, contribution records and the monthly giving report\nNewsletter with subscriber list and confirmations\nAll five site themes, switchable in Settings\nThree admin accounts with office roles\nLeadership team and ministry join requests\nHalf-day staff training, on site or online\n60 days of fixes after launch',
 2),
('ministry_pro', 'Ministry Pro',
 'A finance-grade system with an accountable office team',
 '500–1,500 members · monthly giving KES 500,000–1,500,000',
 240000.00, 12000.00,
 'Everything in Growth\nSMS broadcasts, opt-outs and the outreach dashboard\nRoles and rights for every office (eight ready-made roles, 32 rights)\nTwo-step verification and the tamper-resistant audit log\nSunday offering counting sheet by denomination\nGiving exports, deleted-line trail and a printable board report\nLive stream page and podcast feed\nUp to six admin accounts\nQuarterly review call and next-business-day support\n90 days of fixes after launch',
 3),
('multi_campus', 'Multi-Campus',
 'One brand, many congregations, one set of books',
 '1,500+ members, branches, or a denomination',
 420000.00, 20000.00,
 'Everything in Ministry Pro\nA section for each campus under one brand\nConsolidated giving across campuses, with per-campus reporting\nCustom integrations (SMS gateway, accounting export, CRM)\nUnlimited admin accounts with per-campus scoping\nFour development hours a month for new features\nSame-day support and a 99.9% uptime commitment\nOn-site training and a launch day on the ground',
 4);

INSERT IGNORE INTO billing_addons
    (addon_key, label, price, monthly_fee, unit, help, sort_order)
VALUES
('extra_campus', 'Additional campus or branch', 45000.00, 4000.00, 'one-off',
 'Pages, branding and giving for one more congregation.', 1),
('mpesa_live', 'Live M-Pesa (Daraja) integration', 25000.00, 0.00, 'one-off',
 'STK push and automatic reconciliation instead of monthly statement uploads.', 2),
('content_migration', 'Content migration and copywriting (10 pages)', 15000.00, 0.00, 'one-off',
 'We gather, edit and load what is already on their old site or in print.', 3),
('brand_refresh', 'Logo, colours and brand refresh', 25000.00, 0.00, 'one-off',
 'A logo suite that works on a banner, a phone and a T-shirt.', 4),
('ai_assistant', 'AI church assistant', 12000.00, 2500.00, 'one-off',
 'Answers service times, M-Pesa steps and directions in English and Swahili.', 5),
('sms_bundle', 'SMS bundle — 1,000 messages', 1200.00, 0.00, 'one-off',
 'Loaded into the message centre; billed at cost, no markup.', 6),
('training_day', 'Extra training day for staff', 8000.00, 0.00, 'one-off',
 'A second on-site day for ushers, the finance desk and the media team.', 7),
('seo_setup', 'Search setup and Google listing', 9000.00, 0.00, 'one-off',
 'Titles, descriptions, sitemap and a verified Google Business profile.', 8);

-- Existing installs: voiding a document keeps it in place and records why.
ALTER TABLE billing_documents
    ADD COLUMN IF NOT EXISTS void_reason VARCHAR(255) NOT NULL DEFAULT '' AFTER paid_at,
    ADD COLUMN IF NOT EXISTS voided_at DATETIME NULL AFTER void_reason,
    ADD COLUMN IF NOT EXISTS voided_by VARCHAR(100) NOT NULL DEFAULT '' AFTER voided_at;

INSERT IGNORE INTO billing_settings
    (id, issuer_name, issuer_tagline, issuer_email, issuer_phone, issuer_address,
     currency, vat_rate, deposit_percent, validity_days,
     quote_terms, invoice_terms, receipt_note, updated_at)
VALUES
(1, '', 'Church websites, giving systems and the training to run them', '', '', '',
 'KES', 0.00, 50.00, 30,
 'This quotation is valid for 30 days from the date above.\n50% is payable to start and the balance on launch.\nHosting, SSL and backups are included for the first 12 months; the care plan starts after launch.\nContent we are asked to write is included as described; extra pages are quoted separately.\nTimeline: four to eight weeks from the deposit, depending on how quickly content and photos arrive.',
 'Payment by M-Pesa paybill or bank transfer against the invoice number.\nWork starts once the deposit reflects.\nPlease quote the invoice number on every payment so it can be matched.',
 'Received with thanks. This receipt confirms payment for the work described above.',
 NOW());
