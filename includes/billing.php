<?php
/**
 * Client billing — quotes, invoices and receipts for church website work.
 *
 * The church office already knows how to count money; this file is the other
 * way round. It prices the work we do for *other* churches: four packages,
 * an extras list, and one document that can be sent as a quote and then turned
 * into an invoice or a receipt without retyping a single figure.
 *
 * Prices are Kenyan market rates as at 2026, not guesses:
 *   - brochure church sites quote at KES 25,000–70,000 (Hostnali, Mocky, Bonnie)
 *   - a professional custom church site at KES 78,000–150,000 (Quest, KenZobe)
 *   - a mid-size site with a member portal at KES 300,000–500,000 (KenZobe)
 *   - multi-campus from KES 500,000 (KenZobe) to KES 1.5M (Wise Hustlers)
 *   - care plans at KES 2,500–10,000 a month, or 25,000–100,000 a year (Velion)
 *   - hosting KES 800–5,000 a year, a .co.ke domain KES 1,000–2,500 a year
 *
 * The four tiers sit where *this* system actually lands: it is not a brochure
 * site. Roles and rights, two-step sign-in, an append-only audit trail, a
 * giving ledger with statement import, pledges, SMS and a newsletter are the
 * features that push a church from "KES 40,000 page" into "KES 140,000–250,000
 * system", and the tiers make that difference visible to the church.
 *
 * Everything here is deliberately server-side arithmetic: the browser shows a
 * running total, but save-quote.php recomputes every figure from the tier and
 * add-on keys before it writes a row.
 */

/* ---------------------------------------------------------------------
 *  Small helpers
 * ------------------------------------------------------------------ */

function billing_money($amount)
{
    return number_format((float) $amount, 2, '.', ',');
}

function billing_kes($amount)
{
    return 'KES ' . billing_money($amount);
}

/** A posted money amount: strips the thousand separators people type. */
function billing_number($value)
{
    return (float) str_replace([',', ' ', "\xc2\xa0"], '', (string) $value);
}

/** Has the billing schema been installed? */
function billing_ready(PDO $db)
{
    if (!($db instanceof PDO)) {
        return false;
    }
    try {
        $db->query("SELECT 1 FROM billing_documents LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Install the tables on first use, then report whether they are usable.
 *
 * The panel normally runs as a DML-only account, so the install is best
 * effort: when it cannot create tables the page falls back to the "not
 * installed" screen instead of failing.
 */
function billing_boot(PDO $db)
{
    if (!billing_ready($db)) {
        billing_install_schema($db);
    }
    return billing_ready($db);
}

function billing_status_label($status)
{
    $map = [
        'draft'    => 'Draft',
        'sent'     => 'Sent',
        'accepted' => 'Accepted',
        'declined' => 'Declined',
        'invoiced' => 'Invoiced',
        'issued'   => 'Issued',
        'paid'     => 'Paid',
        'void'     => 'Void',
    ];
    return $map[$status] ?? ucfirst((string) $status);
}

function billing_status_tone($status)
{
    $map = [
        'draft'    => 'default',
        'sent'     => 'info',
        'accepted' => 'success',
        'declined' => 'danger',
        'invoiced' => 'warning',
        'issued'   => 'info',
        'paid'     => 'success',
        'void'     => 'default',
    ];
    return $map[$status] ?? 'default';
}

function billing_type_label($type)
{
    $map = [
        'quote'       => 'Quotation',
        'invoice'     => 'Invoice',
        'receipt'     => 'Receipt',
        'credit_note' => 'Credit note',
    ];
    return $map[$type] ?? 'Document';
}

/* ---------------------------------------------------------------------
 *  The four tiers
 * ------------------------------------------------------------------ */

/**
 * The packages, in order of church size and budget.
 *
 * `includes` is one deliverable per line, printed on the quote so the church
 * can see exactly what the money buys. Keep the wording in the church's terms,
 * not in ours: "SMS broadcasts", not "API integration".
 */
function billing_default_tiers()
{
    return [
        [
            'tier_key'   => 'foundation',
            'name'       => 'Foundation',
            'tagline'    => 'A clear, well-kept presence for a smaller congregation',
            'audience'   => 'Up to 150 members · monthly giving under KES 150,000',
            'build_fee'  => 65000,
            'monthly_fee' => 3500,
            'includes'   => "Eight core pages, written and filled in with you\nSermon archive with audio and notes\nEvents, calendar and RSVPs\nPhoto gallery and ministries\nPrayer, contact and plan-your-visit forms\nGiving page with your M-Pesa till or paybill\nHosting, SSL and weekly backups for the first year\nOne admin account and a walkthrough call\n30 days of fixes after launch",
            'sort_order' => 1,
        ],
        [
            'tier_key'   => 'growth',
            'name'       => 'Growth',
            'tagline'    => 'The full church office, for a congregation that is growing',
            'audience'   => '150–500 members · monthly giving KES 150,000–500,000',
            'build_fee'  => 140000,
            'monthly_fee' => 7500,
            'includes'   => "Everything in Foundation\nGiving ledger with M-Pesa and bank statement import\nPledges, contribution records and the monthly giving report\nNewsletter with subscriber list and confirmations\nAll five site themes, switchable in Settings\nThree admin accounts with office roles\nLeadership team and ministry join requests\nHalf-day staff training, on site or online\n60 days of fixes after launch",
            'sort_order' => 2,
        ],
        [
            'tier_key'   => 'ministry_pro',
            'name'       => 'Ministry Pro',
            'tagline'    => 'A finance-grade system with an accountable office team',
            'audience'   => '500–1,500 members · monthly giving KES 500,000–1,500,000',
            'build_fee'  => 240000,
            'monthly_fee' => 12000,
            'includes'   => "Everything in Growth\nSMS broadcasts, opt-outs and the outreach dashboard\nRoles and rights for every office (eight ready-made roles, 32 rights)\nTwo-step verification and the tamper-resistant audit log\nSunday offering counting sheet by denomination\nGiving exports, deleted-line trail and a printable board report\nLive stream page and podcast feed\nUp to six admin accounts\nQuarterly review call and next-business-day support\n90 days of fixes after launch",
            'sort_order' => 3,
        ],
        [
            'tier_key'   => 'multi_campus',
            'name'       => 'Multi-Campus',
            'tagline'    => 'One brand, many congregations, one set of books',
            'audience'   => '1,500+ members, branches, or a denomination',
            'build_fee'  => 420000,
            'monthly_fee' => 20000,
            'includes'   => "Everything in Ministry Pro\nA section for each campus under one brand\nConsolidated giving across campuses, with per-campus reporting\nCustom integrations (SMS gateway, accounting export, CRM)\nUnlimited admin accounts with per-campus scoping\nFour development hours a month for new features\nSame-day support and a 99.9% uptime commitment\nOn-site training and a launch day on the ground",
            'sort_order' => 4,
        ],
    ];
}

/** Price-list rows from the database, or the defaults before install. */
function billing_tier_rows(PDO $db, $activeOnly = true)
{
    $defaults = billing_default_tiers();
    try {
        $sql = "SELECT * FROM billing_tiers";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY sort_order, id";
        $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            return $rows;
        }
    } catch (Exception $e) {
        // Not installed yet: fall through to the built-in list.
    }
    return $defaults;
}

function billing_tier_by_key(PDO $db, $key)
{
    foreach (billing_tier_rows($db) as $tier) {
        if ($tier['tier_key'] === $key) {
            return $tier;
        }
    }
    return null;
}

/** The deliverables of a tier as an array of lines. */
function billing_tier_includes($tier)
{
    $text = (string) ($tier['includes'] ?? '');
    $lines = preg_split('/\r\n|\r|\n/', $text);
    return array_values(array_filter(array_map('trim', $lines), function ($line) {
        return $line !== '';
    }));
}

/* ---------------------------------------------------------------------
 *  Extras
 * ------------------------------------------------------------------ */

/**
 * Optional lines. `monthly_fee` adds to the care plan rather than the invoice,
 * which is how a hosted assistant or an extra campus really bills.
 */
function billing_default_addons()
{
    return [
        [
            'addon_key' => 'extra_campus',
            'label'     => 'Additional campus or branch',
            'price'     => 45000,
            'monthly_fee' => 4000,
            'unit'      => 'one-off',
            'help'      => 'Pages, branding and giving for one more congregation.',
        ],
        [
            'addon_key' => 'mpesa_live',
            'label'     => 'Live M-Pesa (Daraja) integration',
            'price'     => 25000,
            'monthly_fee' => 0,
            'unit'      => 'one-off',
            'help'      => 'STK push and automatic reconciliation instead of monthly statement uploads.',
        ],
        [
            'addon_key' => 'content_migration',
            'label'     => 'Content migration and copywriting (10 pages)',
            'price'     => 15000,
            'monthly_fee' => 0,
            'unit'      => 'one-off',
            'help'      => 'We gather, edit and load what is already on their old site or in print.',
        ],
        [
            'addon_key' => 'brand_refresh',
            'label'     => 'Logo, colours and brand refresh',
            'price'     => 25000,
            'monthly_fee' => 0,
            'unit'      => 'one-off',
            'help'      => 'A logo suite that works on a banner, a phone and a T-shirt.',
        ],
        [
            'addon_key' => 'ai_assistant',
            'label'     => 'AI church assistant',
            'price'     => 12000,
            'monthly_fee' => 2500,
            'unit'      => 'one-off',
            'help'      => 'Answers service times, M-Pesa steps and directions in English and Swahili.',
        ],
        [
            'addon_key' => 'sms_bundle',
            'label'     => 'SMS bundle — 1,000 messages',
            'price'     => 1200,
            'monthly_fee' => 0,
            'unit'      => 'one-off',
            'help'      => 'Loaded into the message centre; billed at cost, no markup.',
        ],
        [
            'addon_key' => 'training_day',
            'label'     => 'Extra training day for staff',
            'price'     => 8000,
            'monthly_fee' => 0,
            'unit'      => 'one-off',
            'help'      => 'A second on-site day for ushers, the finance desk and the media team.',
        ],
        [
            'addon_key' => 'seo_setup',
            'label'     => 'Search setup and Google listing',
            'price'     => 9000,
            'monthly_fee' => 0,
            'unit'      => 'one-off',
            'help'      => 'Titles, descriptions, sitemap and a verified Google Business profile.',
        ],
    ];
}

function billing_addon_rows(PDO $db, $activeOnly = true)
{
    try {
        $sql = "SELECT * FROM billing_addons";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY sort_order, id";
        $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            return $rows;
        }
    } catch (Exception $e) {
        // Not installed yet.
    }
    $defaults = [];
    foreach (billing_default_addons() as $i => $addon) {
        $addon['sort_order'] = $i + 1;
        $defaults[] = $addon;
    }
    return $defaults;
}

function billing_addon_map(PDO $db)
{
    $map = [];
    foreach (billing_addon_rows($db) as $addon) {
        $map[$addon['addon_key']] = $addon;
    }
    return $map;
}

/* ---------------------------------------------------------------------
 *  Complexity — what pushes a church up a tier
 * ------------------------------------------------------------------ */

/**
 * Feature => [label, points]. Points are effort and risk, not page count: a
 * giving ledger with statement import is four points because money has to
 * reconcile, while a gallery is one.
 */
function billing_features()
{
    return [
        'sermons'      => ['Sermon library with audio', 2],
        'stream'       => ['Live streaming page', 2],
        'giving_page'  => ['Online giving page (M-Pesa)', 3],
        'ledger'       => ['Giving ledger, statement import and reports', 4],
        'pledges'      => ['Pledges and contribution records', 2],
        'events'       => ['Events with RSVPs', 2],
        'ministries'   => ['Ministries and join requests', 1],
        'newsletter'   => ['Newsletter and subscribers', 2],
        'sms'          => ['SMS broadcasts', 2],
        'gallery'      => ['Photo gallery', 1],
        'leadership'   => ['Leadership team pages', 1],
        'care'         => ['Prayer, testimonies and connect forms', 1],
        'roles'        => ['Office roles, two-step sign-in and audit log', 3],
        'multi_campus' => ['More than one campus', 4],
        'podcast'      => ['Podcast feed for Apple and Spotify', 1],
        'brand'        => ['Custom theme and branding', 2],
    ];
}

function billing_feature_points(array $keys)
{
    $all = billing_features();
    $score = 0;
    foreach ($keys as $key) {
        if (isset($all[$key])) {
            $score += (int) $all[$key][1];
        }
    }
    return $score;
}

/** Feature keys that were ticked, filtered to the known list. */
function billing_clean_features($keys)
{
    $all = billing_features();
    $out = [];
    foreach ((array) $keys as $key) {
        $key = trim((string) $key);
        if (isset($all[$key]) && !in_array($key, $out, true)) {
            $out[] = $key;
        }
    }
    return $out;
}

/**
 * Which features each package already covers.
 *
 * This is what makes the recommendation honest: a church is quoted the
 * smallest package whose list already includes everything they ticked, so
 * nobody is sold a package that would have to be built out of scope.
 */
function billing_tier_feature_defaults()
{
    return [
        'foundation' => ['sermons', 'events', 'gallery', 'ministries', 'care', 'giving_page', 'brand'],
        'growth' => ['sermons', 'events', 'gallery', 'ministries', 'care', 'giving_page', 'brand',
            'ledger', 'pledges', 'newsletter', 'leadership'],
        'ministry_pro' => ['sermons', 'events', 'gallery', 'ministries', 'care', 'giving_page', 'brand',
            'ledger', 'pledges', 'newsletter', 'leadership', 'sms', 'roles', 'stream', 'podcast'],
        'multi_campus' => ['sermons', 'events', 'gallery', 'ministries', 'care', 'giving_page', 'brand',
            'ledger', 'pledges', 'newsletter', 'leadership', 'sms', 'roles', 'stream', 'podcast',
            'multi_campus'],
    ];
}

/**
 * Which tier the answers point at.
 *
 * Two independent signals: what the system has to do (the ticked features) and
 * how big the church is. The bigger of the two wins, so a small church that
 * wants the full ledger is not quietly sold a package that cannot run it, and
 * a large church is never put on the smallest package.
 *
 * @return array{tier:string,score:int,by_score:string,by_size:string}
 */
function billing_recommend($congregationSize, array $features)
{
    $score = billing_feature_points($features);
    $size = max(0, (int) $congregationSize);
    $order = ['foundation', 'growth', 'ministry_pro', 'multi_campus'];
    $defaults = billing_tier_feature_defaults();

    $byScore = 'multi_campus';
    foreach ($order as $candidate) {
        if (!array_diff($features, $defaults[$candidate])) {
            $byScore = $candidate;
            break;
        }
    }

    $bySize = $size >= 1500 ? 'multi_campus'
        : ($size >= 500 ? 'ministry_pro'
        : ($size >= 150 ? 'growth' : 'foundation'));

    $rank = max(array_search($byScore, $order, true), array_search($bySize, $order, true));
    $tier = $order[$rank];

    return [
        'tier'     => $tier,
        'score'    => $score,
        'by_score' => $byScore,
        'by_size'  => $bySize,
    ];
}

/**
 * Can this church afford it?
 *
 * A rule of thumb from charity technology guidance: annual spend on the website
 * and its care should sit under about 1.5% of annual giving. Between 1.5% and
 * 3% is a stretch worth naming; above 3% the church is buying tech instead of
 * ministry and the honest answer is a smaller tier or phased delivery.
 *
 * @return array{ratio:float|null,band:string,note:string}
 */
function billing_affordability($firstYearCost, $monthlyGiving)
{
    $monthlyGiving = (float) $monthlyGiving;
    $annualGiving = $monthlyGiving * 12;
    if ($monthlyGiving <= 0 || $annualGiving <= 0) {
        return [
            'ratio' => null,
            'band'  => 'unknown',
            'note'  => 'No monthly giving figure yet, so affordability cannot be judged.',
        ];
    }
    $ratio = ((float) $firstYearCost / $annualGiving) * 100;
    if ($ratio <= 1.5) {
        $band = 'comfortable';
        $note = 'Under 1.5% of annual giving — inside the comfortable band.';
    } elseif ($ratio <= 3.0) {
        $band = 'stretch';
        $note = 'Between 1.5% and 3% of annual giving — workable, but say so before they sign.';
    } else {
        $band = 'high';
        $note = 'Above 3% of annual giving — recommend a smaller tier, a phased build or a matching funder.';
    }
    return ['ratio' => $ratio, 'band' => $band, 'note' => $note];
}

/* ---------------------------------------------------------------------
 *  Documents
 * ------------------------------------------------------------------ */

function billing_settings_row(PDO $db)
{
    $defaults = [
        'issuer_name'    => '',
        'issuer_tagline' => 'Church websites, giving systems and the training to run them',
        'issuer_email'   => '',
        'issuer_phone'   => '',
        'issuer_address' => '',
        'currency'       => 'KES',
        'vat_rate'       => 0,
        'deposit_percent' => 50,
        'validity_days'  => 30,
        'quote_terms'    => "This quotation is valid for 30 days from the date above.\n"
            . "50% is payable to start and the balance on launch.\n"
            . "Hosting, SSL and backups are included for the first 12 months; the care plan starts after launch.\n"
            . "Content we are asked to write is included as described; extra pages are quoted separately.\n"
            . "Timeline: four to eight weeks from the deposit, depending on how quickly content and photos arrive.",
        'invoice_terms'  => "Payment by M-Pesa paybill or bank transfer against the invoice number.\n"
            . "Work starts once the deposit reflects.\n"
            . "Please quote the invoice number on every payment so it can be matched.",
        'receipt_note'   => 'Received with thanks. This receipt confirms payment for the work described above.',
    ];
    try {
        $row = $db->query("SELECT * FROM billing_settings WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return array_merge($defaults, array_filter($row, function ($value) {
                return $value !== null;
            }));
        }
    } catch (Exception $e) {
        // Not installed: the defaults above are the same values.
    }
    return $defaults;
}

/**
 * Who the document comes from.
 *
 * The price list holds the studio's own details; when they are blank the
 * document carries the church site's name and contacts instead, which is the
 * behaviour quote-view has always had. Kept here so the HTML page and the PDF
 * cannot drift apart.
 *
 * Deliberately no fallback to the church site's identity: blank studio fields
 * must stay visibly missing, and block sending, rather than putting the church
 * on a client quotation as the supplier.
 *
 * @return array{name:string,tagline:string,email:string,phone:string,address:string}
 */
function billing_issuer(PDO $db, array $settings = null)
{
    if ($settings === null) {
        $settings = billing_settings_row($db);
    }

    return [
        'name'    => trim((string) ($settings['issuer_name'] ?? '')),
        'tagline' => (string) ($settings['issuer_tagline'] ?? ''),
        'email'   => trim((string) ($settings['issuer_email'] ?? '')),
        'phone'   => trim((string) ($settings['issuer_phone'] ?? '')),
        'address' => trim((string) ($settings['issuer_address'] ?? '')),
    ];
}

/**
 * The studio fields that must be filled in before a document leaves the office.
 *
 * @return string[] Lower-case field labels: name, phone, email.
 */
function billing_issuer_missing(array $settings)
{
    $missing = [];
    if (trim((string) ($settings['issuer_name'] ?? '')) === '') {
        $missing[] = 'name';
    }
    if (trim((string) ($settings['issuer_phone'] ?? '')) === '') {
        $missing[] = 'phone';
    }
    if (trim((string) ($settings['issuer_email'] ?? '')) === '') {
        $missing[] = 'email';
    }
    return $missing;
}

function billing_document_by_id(PDO $db, $id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    try {
        $stmt = $db->prepare("SELECT * FROM billing_documents WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Copy a document's identity and lines onto a new one.
 *
 * The caller supplies the status and any changed fields. New documents never
 * inherit a payment: the amount is passed explicitly so a receipt can carry a
 * balance without silently making a new invoice look paid.
 */
function billing_copy_document(PDO $db, array $doc, $newType, $newReference, $status, $parentId, array $overrides = [], array $settings = null, $createdBy = '')
{
    if ($settings === null) {
        $settings = billing_settings_row($db);
    }

    $fields = [
        'doc_type'           => $newType,
        'reference'          => $newReference,
        'parent_id'          => $parentId,
        'status'             => $status,
        'church_name'        => $doc['church_name'],
        'contact_name'       => $doc['contact_name'],
        'contact_email'      => $doc['contact_email'],
        'contact_phone'      => $doc['contact_phone'],
        'church_location'    => $doc['church_location'],
        'congregation_size'  => (int) $doc['congregation_size'],
        'monthly_giving'     => (float) $doc['monthly_giving'],
        'tier_key'           => $doc['tier_key'],
        'tier_name'          => $doc['tier_name'],
        'complexity_score'   => (int) $doc['complexity_score'],
        'features'           => $doc['features'],
        'build_fee'          => (float) $doc['build_fee'],
        'maintenance_fee'    => (float) $doc['maintenance_fee'],
        'maintenance_months' => (int) $doc['maintenance_months'],
        'subtotal'           => (float) $doc['subtotal'],
        'discount_amount'    => (float) $doc['discount_amount'],
        'vat_rate'           => (float) $doc['vat_rate'],
        'vat_amount'         => (float) $doc['vat_amount'],
        'total'              => (float) $doc['total'],
        'deposit_amount'     => (float) $doc['deposit_amount'],
        'amount_paid'        => 0,
        'issue_date'         => date('Y-m-d'),
        'valid_until'        => date('Y-m-d', strtotime('+14 days')),
        'notes'              => $doc['notes'],
        'terms'              => $newType === 'invoice' ? $settings['invoice_terms'] : ($newType === 'receipt' ? '' : $doc['terms']),
        'created_by'         => substr(trim((string) $createdBy), 0, 100),
        'created_at'         => date('Y-m-d H:i:s'),
    ];
    $fields = array_merge($fields, $overrides);

    $columns = array_keys($fields);
    $stmt = $db->prepare(
        'INSERT INTO billing_documents (' . implode(', ', $columns) . ')
         VALUES (:' . implode(', :', $columns) . ')'
    );
    $params = [];
    foreach ($fields as $column => $value) {
        $params[':' . $column] = $value;
    }
    $stmt->execute($params);
    $newId = (int) $db->lastInsertId();

    $items = billing_document_items($db, (int) $doc['id']);
    $itemStmt = $db->prepare(
        'INSERT INTO billing_document_items
            (document_id, kind, item_key, label, detail, qty, unit_price, amount, monthly_fee, sort_order)
         VALUES (:document_id, :kind, :item_key, :label, :detail, :qty, :unit_price, :amount, :monthly_fee, :sort_order)'
    );
    foreach ($items as $item) {
        $itemStmt->execute([
            ':document_id' => $newId,
            ':kind'        => $item['kind'],
            ':item_key'    => $item['item_key'],
            ':label'       => $item['label'],
            ':detail'      => $item['detail'],
            ':qty'         => $item['qty'],
            ':unit_price'  => $item['unit_price'],
            ':amount'      => $item['amount'],
            ':monthly_fee' => $item['monthly_fee'],
            ':sort_order'  => $item['sort_order'],
        ]);
    }

    return $newId;
}

/**
 * Raise an invoice from an accepted quote, carrying paid-on-acceptance receipts.
 *
 * A quote paid at acceptance has a receipt whose parent is the quote. Once the
 * tax invoice exists, that receipt belongs to the invoice, and the invoice
 * starts paid for exactly the live money received. The quote becomes invoiced
 * and keeps the same paid figure so its history still agrees.
 *
 * @return array{ok:bool,error:string,id:int,reference:string,status:string,carried:int,receipts:string[]}
 */
function billing_convert_quote_to_invoice(PDO $db, array $quote, $by = '', array $settings = null)
{
    $result = ['ok' => false, 'error' => '', 'id' => 0, 'reference' => '', 'status' => '', 'carried' => 0, 'receipts' => []];
    if (($quote['doc_type'] ?? '') !== 'quote') {
        $result['error'] = 'Only a quote can become an invoice.';
        return $result;
    }
    if (!in_array((string) ($quote['status'] ?? ''), ['accepted', 'paid'], true)) {
        $result['error'] = 'Only an accepted or paid quote can become an invoice.';
        return $result;
    }
    if ((float) ($quote['total'] ?? 0) <= 0) {
        $result['error'] = 'This quote has nothing to invoice.';
        return $result;
    }

    $own = !$db->inTransaction();
    try {
        if ($own) {
            $db->beginTransaction();
        }

        $lock = $db->prepare("SELECT * FROM billing_documents WHERE id = :id AND doc_type = 'quote' FOR UPDATE");
        $lock->execute([':id' => (int) ($quote['id'] ?? 0)]);
        $quote = $lock->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$quote) {
            $result['error'] = 'That quote was not found.';
            if ($own) {
                $db->rollBack();
            }
            return $result;
        }
        if (!in_array((string) $quote['status'], ['accepted', 'paid'], true)) {
            $result['error'] = 'Only an accepted or paid quote can become an invoice.';
            if ($own) {
                $db->rollBack();
            }
            return $result;
        }
        if ((float) $quote['total'] <= 0) {
            $result['error'] = 'This quote has nothing to invoice.';
            if ($own) {
                $db->rollBack();
            }
            return $result;
        }

        $invoiceStmt = $db->prepare(
            "SELECT COUNT(*) FROM billing_documents
             WHERE doc_type = 'invoice' AND parent_id = :id AND status <> 'void'"
        );
        $invoiceStmt->execute([':id' => (int) $quote['id']]);
        if ((int) $invoiceStmt->fetchColumn() > 0) {
            $result['error'] = 'This quote already has a live invoice.';
            if ($own) {
                $db->rollBack();
            }
            return $result;
        }

        $receiptStmt = $db->prepare(
            "SELECT id, reference, amount_paid, status FROM billing_documents
             WHERE doc_type = 'receipt' AND parent_id = :id ORDER BY id FOR UPDATE"
        );
        $receiptStmt->execute([':id' => (int) $quote['id']]);
        $receipts = $receiptStmt->fetchAll(PDO::FETCH_ASSOC);

        $carriedPaid = 0.0;
        $receiptRefs = [];
        foreach ($receipts as $receipt) {
            if ((string) $receipt['status'] === 'void') {
                continue;
            }
            $carriedPaid += (float) $receipt['amount_paid'];
            $receiptRefs[] = (string) $receipt['reference'];
        }
        $carriedPaid = round($carriedPaid, 2);

        if ((string) $quote['status'] === 'paid' && $carriedPaid + 0.01 < (float) $quote['total']) {
            $result['error'] = 'This quote is marked paid, but its receipts do not cover the total. Record the payment again before raising the invoice.';
            if ($own) {
                $db->rollBack();
            }
            return $result;
        }

        $reference = billing_next_reference($db, 'invoice');
        $status = $carriedPaid + 0.01 >= (float) $quote['total'] ? 'paid' : 'invoiced';
        $newId = billing_copy_document(
            $db,
            $quote,
            'invoice',
            $reference,
            $status,
            (int) $quote['id'],
            ['amount_paid' => $carriedPaid],
            $settings,
            $by
        );

        $db->prepare(
            "UPDATE billing_documents
             SET parent_id = :invoice, updated_at = NOW()
             WHERE doc_type = 'receipt' AND parent_id = :quote"
        )->execute([':invoice' => $newId, ':quote' => (int) $quote['id']]);

        $db->prepare(
            "UPDATE billing_documents
             SET status = 'invoiced', amount_paid = :paid, updated_at = NOW()
             WHERE id = :id AND doc_type = 'quote'"
        )->execute([':paid' => $carriedPaid, ':id' => (int) $quote['id']]);

        if ($own) {
            $db->commit();
        }
        return [
            'ok' => true,
            'error' => '',
            'id' => $newId,
            'reference' => $reference,
            'status' => $status,
            'carried' => count($receiptRefs),
            'receipts' => $receiptRefs,
        ];
    } catch (Exception $e) {
        if ($own && $db->inTransaction()) {
            $db->rollBack();
        }
        $result['error'] = 'The invoice could not be raised. Nothing was changed.';
        return $result;
    }
}

/** Live credit notes against an invoice, which reduce what is still due. */
function billing_invoice_credits(PDO $db, $invoiceId)
{
    try {
        $stmt = $db->prepare(
            "SELECT COALESCE(SUM(total), 0) FROM billing_documents
             WHERE doc_type = 'credit_note' AND parent_id = :id AND status <> 'void'"
        );
        $stmt->execute([':id' => (int) $invoiceId]);
        return round((float) $stmt->fetchColumn(), 2);
    } catch (Exception $e) {
        return 0.0;
    }
}

/** What is still due, after payments and live credit notes. */
function billing_document_balance(PDO $db, array $doc)
{
    $total = (float) ($doc['total'] ?? 0);
    $paid = (float) ($doc['amount_paid'] ?? 0);
    if (($doc['doc_type'] ?? '') === 'invoice') {
        $paid += billing_invoice_credits($db, (int) ($doc['id'] ?? 0));
    }
    return max(0, round($total - $paid, 2));
}

/**
 * Void a document without deleting it.
 *
 * A receipt gives its money back to the invoice; an invoice can only be voided
 * once its receipts and credits are void, and its quote returns to accepted so
 * it can be invoiced again.
 *
 * @return array{ok:bool,error:string}
 */
function billing_void_document(PDO $db, array $doc, $reason, $by = '')
{
    $id = (int) ($doc['id'] ?? 0);
    $type = (string) ($doc['doc_type'] ?? '');
    $reason = trim((string) $reason);
    $by = substr(trim((string) $by), 0, 100);

    if (!in_array($type, ['invoice', 'receipt', 'credit_note'], true)) {
        return ['ok' => false, 'error' => 'Only an invoice, receipt or credit note can be voided.'];
    }
    if ((string) ($doc['status'] ?? '') === 'void') {
        return ['ok' => false, 'error' => 'This document is already void.'];
    }
    if ($reason === '') {
        return ['ok' => false, 'error' => 'Give a reason for voiding this document.'];
    }
    if ((function_exists('mb_strlen') ? mb_strlen($reason) : strlen($reason)) > 255) {
        return ['ok' => false, 'error' => 'Keep the void reason to 255 characters or fewer.'];
    }

    if ($type === 'invoice') {
        if ((float) $doc['amount_paid'] > 0.005) {
            return ['ok' => false, 'error' => 'Void its receipts first; the payments must come off the invoice before it is voided.'];
        }
        $live = $db->prepare("SELECT COUNT(*) FROM billing_documents WHERE doc_type = 'receipt' AND parent_id = :id AND status <> 'void'");
        $live->execute([':id' => $id]);
        if ((int) $live->fetchColumn() > 0) {
            return ['ok' => false, 'error' => 'Void its receipts first; the payments must come off the invoice before it is voided.'];
        }
        if (billing_invoice_credits($db, $id) > 0.005) {
            return ['ok' => false, 'error' => 'Void its credit notes before voiding the invoice.'];
        }
    }

    $own = !$db->inTransaction();
    try {
        if ($own) {
            $db->beginTransaction();
        }

        $stmt = $db->prepare(
            "UPDATE billing_documents
             SET status = 'void', void_reason = :reason, voided_at = NOW(), voided_by = :by, updated_at = NOW()
             WHERE id = :id AND status <> 'void'"
        );
        $stmt->execute([':reason' => $reason, ':by' => $by, ':id' => $id]);
        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('The document was already void.');
        }

        if ($type === 'receipt' && (int) ($doc['parent_id'] ?? 0) > 0) {
            $parent = billing_document_by_id($db, (int) $doc['parent_id']);
            if ($parent) {
                $newPaid = max(0, round((float) $parent['amount_paid'] - (float) $doc['amount_paid'], 2));
                $credits = $parent['doc_type'] === 'invoice' ? billing_invoice_credits($db, (int) $parent['id']) : 0.0;
                $settled = $newPaid + $credits + 0.01 >= (float) $parent['total'];
                $status = $parent['doc_type'] === 'invoice'
                    ? ($settled ? 'paid' : 'invoiced')
                    : ($settled ? 'paid' : 'accepted');
                $db->prepare('UPDATE billing_documents SET amount_paid = :paid, status = :status, updated_at = NOW() WHERE id = :id')
                   ->execute([':paid' => $newPaid, ':status' => $status, ':id' => (int) $parent['id']]);

                if ($parent['doc_type'] === 'invoice' && (int) ($parent['parent_id'] ?? 0) > 0) {
                    $db->prepare("UPDATE billing_documents SET status = :status, amount_paid = :paid, updated_at = NOW() WHERE id = :id AND doc_type = 'quote'")
                       ->execute([
                           ':status' => $settled ? 'paid' : 'invoiced',
                           ':paid'   => $settled ? (float) $parent['total'] : 0,
                           ':id'     => (int) $parent['parent_id'],
                       ]);
                }
            }
        }

        if ($type === 'invoice' && (int) ($doc['parent_id'] ?? 0) > 0) {
            $other = $db->prepare("SELECT COUNT(*) FROM billing_documents WHERE doc_type = 'invoice' AND parent_id = :parent AND status <> 'void' AND id <> :id");
            $other->execute([':parent' => (int) $doc['parent_id'], ':id' => $id]);
            if ((int) $other->fetchColumn() === 0) {
                $db->prepare("UPDATE billing_documents SET status = 'accepted', amount_paid = 0, updated_at = NOW() WHERE id = :id AND doc_type = 'quote'")
                   ->execute([':id' => (int) $doc['parent_id']]);
            }
        }

        if ($own) {
            $db->commit();
        }
        return ['ok' => true, 'error' => ''];
    } catch (Exception $e) {
        if ($own && $db->inTransaction()) {
            $db->rollBack();
        }
        return ['ok' => false, 'error' => 'The document could not be voided.'];
    }
}

/**
 * Issue a credit note against an invoice.
 *
 * The invoice keeps its original total; the outstanding balance is total minus
 * payments minus live credits, so the correction stays traceable.
 *
 * @return array{ok:bool,error:string,id:int,reference:string}
 */
function billing_issue_credit_note(PDO $db, array $invoice, $amount, $reason, $by = '')
{
    $result = ['ok' => false, 'error' => '', 'id' => 0, 'reference' => ''];
    if (($invoice['doc_type'] ?? '') !== 'invoice') {
        $result['error'] = 'A credit note can only be issued against an invoice.';
        return $result;
    }
    if (($invoice['status'] ?? '') === 'void') {
        $result['error'] = 'A void invoice cannot take a credit note.';
        return $result;
    }

    $amount = round((float) billing_number($amount), 2);
    $reason = trim((string) $reason);
    $by = substr(trim((string) $by), 0, 100);
    if ($amount <= 0) {
        $result['error'] = 'Enter a credit amount greater than zero.';
        return $result;
    }
    if ($reason === '') {
        $result['error'] = 'Give a reason for the credit note.';
        return $result;
    }
    if ((function_exists('mb_strlen') ? mb_strlen($reason) : strlen($reason)) > 255) {
        $result['error'] = 'Keep the credit reason to 255 characters or fewer.';
        return $result;
    }

    $available = round((float) $invoice['total'] - billing_invoice_credits($db, (int) $invoice['id']), 2);
    if ($amount > $available + 0.005) {
        $result['error'] = 'The credit is more than the invoice value still available to credit (' . billing_kes($available) . ').';
        return $result;
    }

    $own = !$db->inTransaction();
    try {
        if ($own) {
            $db->beginTransaction();
        }
        $reference = billing_next_reference($db, 'credit_note');
        $stmt = $db->prepare(
            "INSERT INTO billing_documents
                (doc_type, reference, parent_id, status, church_name, contact_name, contact_email, contact_phone,
                 church_location, congregation_size, monthly_giving, tier_key, tier_name, complexity_score, features,
                 build_fee, maintenance_fee, maintenance_months, subtotal, discount_amount, vat_rate, vat_amount, total,
                 deposit_amount, amount_paid, issue_date, valid_until, notes, terms, created_by, created_at)
             VALUES
                ('credit_note', :reference, :parent_id, 'issued', :church_name, :contact_name, :contact_email, :contact_phone,
                 :church_location, :congregation_size, :monthly_giving, :tier_key, :tier_name, :complexity_score, :features,
                 0, 0, 1, :subtotal, 0, 0, 0, :total,
                 0, 0, :issue_date, NULL, :notes, '', :created_by, NOW())"
        );
        $stmt->execute([
            ':reference'        => $reference,
            ':parent_id'        => (int) $invoice['id'],
            ':church_name'      => $invoice['church_name'],
            ':contact_name'     => $invoice['contact_name'],
            ':contact_email'    => $invoice['contact_email'],
            ':contact_phone'    => $invoice['contact_phone'],
            ':church_location'  => $invoice['church_location'],
            ':congregation_size' => (int) $invoice['congregation_size'],
            ':monthly_giving'   => (float) $invoice['monthly_giving'],
            ':tier_key'         => $invoice['tier_key'],
            ':tier_name'        => $invoice['tier_name'],
            ':complexity_score' => (int) $invoice['complexity_score'],
            ':features'         => $invoice['features'],
            ':subtotal'         => $amount,
            ':total'            => $amount,
            ':issue_date'       => date('Y-m-d'),
            ':notes'            => $reason,
            ':created_by'       => $by,
        ]);
        $id = (int) $db->lastInsertId();

        $db->prepare(
            "INSERT INTO billing_document_items
                (document_id, kind, item_key, label, detail, qty, unit_price, amount, monthly_fee, sort_order)
             VALUES (:document_id, 'credit', 'credit_note', 'Credit adjustment', :detail, 1, :unit_price, :amount, 0, 0)"
        )->execute([
            ':document_id' => $id,
            ':detail'      => $reason,
            ':unit_price'  => $amount,
            ':amount'      => $amount,
        ]);

        if ($own) {
            $db->commit();
        }
        $result['ok'] = true;
        $result['id'] = $id;
        $result['reference'] = $reference;
        return $result;
    } catch (Exception $e) {
        if ($own && $db->inTransaction()) {
            $db->rollBack();
        }
        $result['error'] = 'The credit note could not be issued.';
        return $result;
    }
}

function billing_document_items(PDO $db, $documentId)
{
    try {
        $stmt = $db->prepare("SELECT * FROM billing_document_items WHERE document_id = :id ORDER BY sort_order, id");
        $stmt->execute([':id' => (int) $documentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/** Every email send recorded against one document, newest last. */
function billing_document_emails(PDO $db, $documentId)
{
    try {
        $stmt = $db->prepare(
            "SELECT * FROM billing_document_emails WHERE document_id = :id ORDER BY id"
        );
        $stmt->execute([':id' => (int) $documentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Record a send in the document's paper trail.
 *
 * Best effort, like the audit log: the mail has already gone, so a missing
 * trail row must not turn a delivered document into an error page.
 */
function billing_record_email(PDO $db, $documentId, $email, $subject, $attachment, $by = '')
{
    try {
        $stmt = $db->prepare(
            "INSERT INTO billing_document_emails
                (document_id, email, subject, attachment, sent_by, sent_at)
             VALUES (:document_id, :email, :subject, :attachment, :sent_by, :sent_at)"
        );
        return $stmt->execute([
            ':document_id' => (int) $documentId,
            ':email'       => substr(trim((string) $email), 0, 190),
            ':subject'     => substr(trim((string) $subject), 0, 190),
            ':attachment'  => substr(trim((string) $attachment), 0, 120),
            ':sent_by'     => substr(trim((string) $by), 0, 100),
            ':sent_at'     => date('Y-m-d H:i:s'),
        ]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Delete a draft quote and everything that hangs off it.
 *
 * The recorded sends are part of the document: a trail row left behind after
 * the draft is gone would point at a reference nobody can open. Only a draft
 * quote is ever removed — sent documents are kept — and the caller owns the
 * transaction.
 *
 * @return int 1 when the draft was deleted, 0 when this is not a draft quote.
 */
function billing_delete_draft(PDO $db, $documentId)
{
    $id = (int) $documentId;
    $find = $db->prepare(
        "SELECT 1 FROM billing_documents WHERE id = :id AND doc_type = 'quote' AND status = 'draft'"
    );
    $find->execute([':id' => $id]);
    if (!$find->fetchColumn()) {
        return 0;
    }

    $db->prepare('DELETE FROM billing_document_emails WHERE document_id = :id')->execute([':id' => $id]);
    $db->prepare('DELETE FROM billing_document_items WHERE document_id = :id')->execute([':id' => $id]);
    $db->prepare('DELETE FROM billing_documents WHERE id = :id')->execute([':id' => $id]);

    return 1;
}

/** The next free number for this document type, e.g. QTE-2026-0007. */
function billing_next_reference(PDO $db, $docType)
{
    $prefixes = ['quote' => 'QTE', 'invoice' => 'INV', 'receipt' => 'RCT', 'credit_note' => 'CRN'];
    $prefix = $prefixes[$docType] ?? 'DOC';
    $year = date('Y');
    $next = 1;
    try {
        $stmt = $db->prepare(
            "SELECT MAX(CAST(SUBSTRING_INDEX(reference, '-', -1) AS UNSIGNED)) AS n
             FROM billing_documents
             WHERE doc_type = :type AND reference LIKE :like"
        );
        $stmt->execute([':type' => $docType, ':like' => $prefix . '-' . $year . '-%']);
        $next = ((int) $stmt->fetchColumn()) + 1;
    } catch (Exception $e) {
        $next = 1;
    }
    return $prefix . '-' . $year . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

/**
 * Recompute a document's money from its lines.
 *
 * Only build and one-off add-on lines are payable now; the care plan line is
 * monthly, so it is reported separately and never folded into the invoice.
 *
 * @return array{build:float,addons:float,subtotal:float,discount:float,taxable:float,vat:float,total:float,deposit:float,monthly:float,months:int,first_year:float}
 */
function billing_totals(array $items, $discount, $vatRate, $depositPercent, $months = 12)
{
    $build = 0.0;
    $addons = 0.0;
    $monthly = 0.0;
    $months = max(1, (int) $months);

    foreach ($items as $item) {
        $kind = $item['kind'] ?? '';
        $amount = (float) ($item['amount'] ?? 0);
        if ($kind === 'build') {
            $build += $amount;
        } elseif ($kind === 'addon') {
            $addons += $amount;
            $monthly += (float) ($item['monthly_fee'] ?? 0);
        } elseif ($kind === 'maintenance') {
            $monthly += (float) ($item['unit_price'] ?? 0);
        }
    }

    $subtotal = $build + $addons;
    $discount = max(0, min((float) $discount, $subtotal));
    $taxable = $subtotal - $discount;
    $vatRate = max(0, (float) $vatRate);
    $vat = round($taxable * $vatRate / 100, 2);
    $total = $taxable + $vat;
    $deposit = round($total * max(0, (float) $depositPercent) / 100, 2);

    return [
        'build'      => round($build, 2),
        'addons'     => round($addons, 2),
        'subtotal'   => round($subtotal, 2),
        'discount'   => round($discount, 2),
        'taxable'    => round($taxable, 2),
        'vat'        => $vat,
        'total'      => round($total, 2),
        'deposit'    => $deposit,
        'monthly'    => round($monthly, 2),
        'months'     => $months,
        'first_year' => round($total + $monthly * $months, 2),
    ];
}

/**
 * The VAT that sits inside a part payment.
 *
 * A receipt for part of an invoice has to carry its share of the VAT, or the
 * receipts would never add up to what was invoiced. The share is proportional
 * to the money received; the payment that clears the invoice takes whatever
 * VAT is left on the earlier receipts, so rounding cannot leave a cent behind.
 * Receipts issued before this rule existed carry no VAT, and the closing
 * payment makes those good too. No VAT on the parent means the receipt stays a
 * single line for the whole amount received.
 *
 * @return array{subtotal:float,vat:float,total:float}
 */
function billing_vat_share($amount, $vatAmount, $total, $settlesInvoice = false, $vatAlreadyReceipted = 0)
{
    $amount = round((float) $amount, 2);
    $vatAmount = round((float) $vatAmount, 2);
    $total = round((float) $total, 2);

    if ($amount <= 0 || $vatAmount <= 0 || $total <= 0) {
        return ['subtotal' => $amount, 'vat' => 0.0, 'total' => $amount];
    }

    $vat = $settlesInvoice
        ? round($vatAmount - (float) $vatAlreadyReceipted, 2)
        : round($amount * $vatAmount / $total, 2);
    $vat = max(0.0, min($vat, $amount));
    $subtotal = round($amount - $vat, 2);

    // Both are 2dp, so the receipt always totals exactly what was received.
    return ['subtotal' => $subtotal, 'vat' => $vat, 'total' => $amount];
}

/* ---------------------------------------------------------------------
 *  Schema
 * ------------------------------------------------------------------ */

/**
 * The tables, as statements the installer and the SQL file both use.
 *
 * The admin panel normally runs as a DML-only account, so this is only a
 * convenience for a local install; the real install path is
 * `mysql ... < database/billing-schema.sql`.
 */
function billing_schema_statements()
{
    return [
        "CREATE TABLE IF NOT EXISTS billing_tiers (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS billing_addons (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS billing_settings (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "ALTER TABLE billing_settings
            ADD COLUMN IF NOT EXISTS module_enabled TINYINT(1) NOT NULL DEFAULT 1,
            ADD COLUMN IF NOT EXISTS retired_at DATETIME NULL,
            ADD COLUMN IF NOT EXISTS retired_by VARCHAR(100) NOT NULL DEFAULT '',
            ADD COLUMN IF NOT EXISTS retirement_reason VARCHAR(255) NOT NULL DEFAULT ''",

        "CREATE TABLE IF NOT EXISTS billing_documents (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "ALTER TABLE billing_documents
            ADD COLUMN IF NOT EXISTS void_reason VARCHAR(255) NOT NULL DEFAULT '' AFTER paid_at,
            ADD COLUMN IF NOT EXISTS voided_at DATETIME NULL AFTER void_reason,
            ADD COLUMN IF NOT EXISTS voided_by VARCHAR(100) NOT NULL DEFAULT '' AFTER voided_at",

        "CREATE TABLE IF NOT EXISTS billing_document_emails (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            document_id INT UNSIGNED NOT NULL,
            email VARCHAR(190) NOT NULL,
            subject VARCHAR(190) NOT NULL DEFAULT '',
            attachment VARCHAR(120) NOT NULL DEFAULT '',
            sent_by VARCHAR(100) NOT NULL DEFAULT '',
            sent_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_billing_email_doc (document_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS billing_document_items (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}

/** Create the tables and seed the price list when it is empty. */
function billing_install_schema(PDO $db)
{
    if (!($db instanceof PDO)) {
        return false;
    }
    try {
        foreach (billing_schema_statements() as $sql) {
            $db->exec($sql);
        }
    } catch (Exception $e) {
        return false;
    }

    try {
        $count = (int) $db->query("SELECT COUNT(*) FROM billing_tiers")->fetchColumn();
        if ($count === 0) {
            $stmt = $db->prepare(
                "INSERT IGNORE INTO billing_tiers
                    (tier_key, name, tagline, audience, build_fee, monthly_fee, includes, sort_order)
                 VALUES (:tier_key, :name, :tagline, :audience, :build_fee, :monthly_fee, :includes, :sort_order)"
            );
            foreach (billing_default_tiers() as $tier) {
                $stmt->execute([
                    ':tier_key'   => $tier['tier_key'],
                    ':name'       => $tier['name'],
                    ':tagline'    => $tier['tagline'],
                    ':audience'   => $tier['audience'],
                    ':build_fee'  => $tier['build_fee'],
                    ':monthly_fee' => $tier['monthly_fee'],
                    ':includes'   => $tier['includes'],
                    ':sort_order' => $tier['sort_order'],
                ]);
            }
        }
    } catch (Exception $e) {
        return false;
    }

    try {
        $count = (int) $db->query("SELECT COUNT(*) FROM billing_addons")->fetchColumn();
        if ($count === 0) {
            $stmt = $db->prepare(
                "INSERT IGNORE INTO billing_addons
                    (addon_key, label, price, monthly_fee, unit, help, sort_order)
                 VALUES (:addon_key, :label, :price, :monthly_fee, :unit, :help, :sort_order)"
            );
            foreach (billing_default_addons() as $i => $addon) {
                $stmt->execute([
                    ':addon_key'  => $addon['addon_key'],
                    ':label'      => $addon['label'],
                    ':price'      => $addon['price'],
                    ':monthly_fee' => $addon['monthly_fee'],
                    ':unit'       => $addon['unit'],
                    ':help'       => $addon['help'],
                    ':sort_order' => $i + 1,
                ]);
            }
        }
    } catch (Exception $e) {
        return false;
    }

    try {
        $count = (int) $db->query("SELECT COUNT(*) FROM billing_settings")->fetchColumn();
        if ($count === 0) {
            $defaults = billing_settings_row($db);
            $stmt = $db->prepare(
                "INSERT IGNORE INTO billing_settings
                    (id, issuer_name, issuer_tagline, issuer_email, issuer_phone, issuer_address,
                     currency, vat_rate, deposit_percent, validity_days,
                     quote_terms, invoice_terms, receipt_note, updated_at)
                 VALUES
                    (1, :issuer_name, :issuer_tagline, :issuer_email, :issuer_phone, :issuer_address,
                     :currency, :vat_rate, :deposit_percent, :validity_days,
                     :quote_terms, :invoice_terms, :receipt_note, NOW())"
            );
            $stmt->execute([
                ':issuer_name'    => $defaults['issuer_name'],
                ':issuer_tagline' => $defaults['issuer_tagline'],
                ':issuer_email'   => $defaults['issuer_email'],
                ':issuer_phone'   => $defaults['issuer_phone'],
                ':issuer_address' => $defaults['issuer_address'],
                ':currency'       => $defaults['currency'],
                ':vat_rate'       => $defaults['vat_rate'],
                ':deposit_percent' => $defaults['deposit_percent'],
                ':validity_days'  => $defaults['validity_days'],
                ':quote_terms'    => $defaults['quote_terms'],
                ':invoice_terms'  => $defaults['invoice_terms'],
                ':receipt_note'   => $defaults['receipt_note'],
            ]);
        }
    } catch (Exception $e) {
        return false;
    }

    return true;
}
