<?php
/**
 * Manual giving → the giving ledger.
 *
 * A contribution typed into the admin (cash, or an M-Pesa/bank payment someone
 * reports to the office) and a confirmed pledge are real money, so they are
 * written to giving_transactions beside the imported statement lines. That
 * keeps one uniform structure and one set of monthly totals for every channel.
 *
 * Each line carries the pledge it came from, so a pledge that is put back to
 * Pledged or Cancelled can take its money out of the totals without the record
 * being destroyed: the lines are marked "excluded" and stay visible in the
 * ledger, ready to be restored.
 *
 * Nothing here trusts row data from the browser: the callers pass values they
 * have already validated.
 */

require_once __DIR__ . '/giving-audit.php';
require_once __DIR__ . '/giving-reference.php';

/** Map a form payment method to the ledger's source/channel pair. */
function giving_entry_channel($method)
{
    $map = [
        'cash'    => ['cash', 'cash'],
        'mpesa'   => ['mpesa', 'mpesa'],
        'till'    => ['mpesa', 'mpesa_till'],
        'paybill' => ['mpesa', 'mpesa_paybill'],
        'bank'    => ['bank', 'bank'],
    ];
    $method = strtolower(trim((string) $method));
    return isset($map[$method]) ? $map[$method] : ['cash', 'cash'];
}

/** Human label for a payment method, for the ledger description. */
function giving_entry_method_label($method)
{
    $labels = [
        'cash'    => 'Cash',
        'mpesa'   => 'M-Pesa',
        'till'    => 'M-Pesa till',
        'paybill' => 'M-Pesa paybill',
        'bank'    => 'Bank transfer',
    ];
    $method = strtolower(trim((string) $method));
    return isset($labels[$method]) ? $labels[$method] : 'Manual entry';
}

/** Is the giving ledger installed? Recording still works without it. */
function giving_entry_ready($db)
{
    try {
        $db->query("SELECT 1 FROM giving_transactions LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/** Keep a manual category inside the ledger's vocabulary. */
function giving_entry_category($category)
{
    // The statement parser owns the canonical list (it also produces Building
    // Fund, Missions and so on). Fall back to the same values when it has not
    // been loaded, so a manual entry can always use what an import can.
    $allowed = function_exists('stmt_categories')
        ? stmt_categories()
        : ['Tithe', 'Offering', 'Seed', 'First-Fruits', 'Sacrifice', 'Thanksgiving',
           'Building Fund', 'Missions', 'Welfare', 'Youth & Children', 'Pledge',
           'Other', 'Bank Charges', 'Uncategorised'];
    $category = trim((string) $category);
    return in_array($category, $allowed, true) ? $category : 'Uncategorised';
}

/* ---------------------------------------------------------------------
 *  A pledge's money in the ledger
 * ------------------------------------------------------------------ */

/**
 * Ledger money recorded for one pledge.
 *
 * @param bool $excluded true for lines that are currently excluded from totals
 * @return array{lines:int,total:float}
 */
function giving_entry_pledge_totals($db, $pledgeId, $excluded)
{
    $totals = ['lines' => 0, 'total' => 0.0];
    $pledgeId = (int) $pledgeId;
    if ($pledgeId <= 0 || !giving_entry_ready($db)) {
        return $totals;
    }

    try {
        $stmt = $db->prepare(
            "SELECT COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total
             FROM giving_transactions
             WHERE pledge_id = :id AND direction = 'in' AND status "
            . ($excluded ? "= 'excluded'" : "<> 'excluded'")
        );
        $stmt->execute([':id' => $pledgeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $totals['lines'] = (int) $row['n'];
            $totals['total'] = (float) $row['total'];
        }
    } catch (Exception $e) {
        // Ledger not installed or not readable: nothing to move.
    }

    return $totals;
}

/**
 * Take a pledge's money out of the totals without deleting anything.
 *
 * @return array{lines:int,total:float} what was excluded
 */
function giving_entry_exclude_pledge($db, $pledgeId)
{
    $counted = giving_entry_pledge_totals($db, $pledgeId, false);
    if ($counted['lines'] === 0) {
        return $counted;
    }

    try {
        $ids = $db->prepare(
            "SELECT id FROM giving_transactions
             WHERE pledge_id = :id AND direction = 'in' AND status <> 'excluded'"
        );
        $ids->execute([':id' => (int) $pledgeId]);
        $txnIds = array_map('intval', $ids->fetchAll(PDO::FETCH_COLUMN));

        $stmt = $db->prepare(
            "UPDATE giving_transactions SET status = 'excluded'
             WHERE pledge_id = :id AND direction = 'in' AND status <> 'excluded'"
        );
        $stmt->execute([':id' => (int) $pledgeId]);

        foreach ($txnIds as $txnId) {
            giving_audit_log($db, $txnId, 'excluded', 'Taken out of the totals', null,
                'Pledge #' . (int) $pledgeId . ' was put back to pledged or cancelled.');
        }
    } catch (Exception $e) {
        return ['lines' => 0, 'total' => 0.0];
    }

    return $counted;
}

/** Put a pledge's excluded lines back into the totals. */
function giving_entry_restore_pledge($db, $pledgeId)
{
    $pledgeId = (int) $pledgeId;
    if ($pledgeId <= 0 || !giving_entry_ready($db)) {
        return 0;
    }

    try {
        $ids = $db->prepare(
            "SELECT id FROM giving_transactions WHERE pledge_id = :id AND status = 'excluded'"
        );
        $ids->execute([':id' => $pledgeId]);
        $txnIds = array_map('intval', $ids->fetchAll(PDO::FETCH_COLUMN));

        $stmt = $db->prepare(
            "UPDATE giving_transactions SET status = 'verified'
             WHERE pledge_id = :id AND status = 'excluded'"
        );
        $stmt->execute([':id' => $pledgeId]);

        foreach ($txnIds as $txnId) {
            giving_audit_log($db, $txnId, 'restored', 'Put back into the totals', null,
                'Pledge #' . $pledgeId . ' was confirmed again.');
        }
        return $stmt->rowCount();
    } catch (Exception $e) {
        return 0;
    }
}

/* ---------------------------------------------------------------------
 *  Recording one money movement
 * ------------------------------------------------------------------ */

/**
 * Write one money movement into the ledger.
 *
 * @param PDO   $db
 * @param array $entry pledge_id, key, source, channel, date, reference,
 *                     description, name, phone, account, amount, category,
 *                     status, notes
 * @return string saved|restored|already|skipped|unavailable
 */
function giving_entry_record($db, array $entry)
{
    $row = array_merge([
        'pledge_id'   => 0,
        'key'         => '',
        'source'      => 'cash',
        'channel'     => 'cash',
        'date'        => date('Y-m-d H:i:s'),
        'reference'   => '',
        'description' => '',
        'name'        => '',
        'phone'       => '',
        'account'     => '',
        'amount'      => 0,
        'category'    => 'Uncategorised',
        'status'      => 'verified',
        'notes'       => '',
    ], $entry);

    $amount = round((float) $row['amount'], 2);
    $key = trim((string) $row['key']);
    $pledgeId = (int) $row['pledge_id'];

    if ($amount <= 0 || $key === '') {
        return 'skipped';
    }
    if (!giving_entry_ready($db)) {
        return 'unavailable';
    }

    // The same money being recorded again for a pledge that was un-confirmed
    // brings its excluded lines back, instead of adding a second line for it.
    if ($pledgeId > 0) {
        $excluded = giving_entry_pledge_totals($db, $pledgeId, true);
        if ($excluded['lines'] > 0 && abs($excluded['total'] - $amount) < 0.005) {
            giving_entry_restore_pledge($db, $pledgeId);
            return 'restored';
        }
    }

    $reference = substr(trim((string) $row['reference']), 0, 80);
    $money = number_format($amount, 2, '.', '');

    // A generic narration is not a receipt code: it cannot prove this money is
    // already in the ledger, so it is dropped rather than used for dedupe.
    if (!giving_reference_specific($reference)) {
        $reference = '';
    }

    // Same receipt code, same amount: this money is already in the ledger.
    if ($reference !== '') {
        try {
            $seen = $db->prepare("SELECT id FROM giving_transactions
                                  WHERE reference = :ref AND amount = :amount AND direction = 'in'
                                    AND DATE(txn_date) = DATE(:day)
                                  LIMIT 1");
            $seen->execute([
                ':ref'    => $reference,
                ':amount' => $money,
                ':day'    => substr((string) $row['date'], 0, 10),
            ]);
            if ($seen->fetchColumn() !== false) {
                return 'already';
            }
        } catch (Exception $e) {
            return 'unavailable';
        }
    }

    $status = in_array($row['status'], ['unreviewed', 'verified', 'excluded'], true)
        ? $row['status']
        : 'verified';

    try {
        $insert = $db->prepare(
            "INSERT IGNORE INTO giving_transactions
                (import_id, pledge_id, source, channel, txn_date, reference, description, payer_name,
                 payer_phone, account_ref, amount, direction, category, status, fingerprint, notes)
             VALUES (NULL, :pledge_id, :source, :channel, :date, :reference, :description, :name,
                 :phone, :account, :amount, 'in', :category, :status, :fingerprint, :notes)"
        );
        $insert->execute([
            ':pledge_id'   => $pledgeId > 0 ? $pledgeId : null,
            ':source'      => substr((string) $row['source'], 0, 20),
            ':channel'     => substr((string) $row['channel'], 0, 30),
            ':date'        => $row['date'],
            ':reference'   => $reference,
            ':description' => substr((string) $row['description'], 0, 255),
            ':name'        => substr((string) $row['name'], 0, 120),
            ':phone'       => substr((string) $row['phone'], 0, 30),
            ':account'     => substr((string) $row['account'], 0, 80),
            ':amount'      => $money,
            ':category'    => giving_entry_category($row['category']),
            ':status'      => $status,
            ':fingerprint' => hash('sha256', 'manual|' . $key . '|' . $money),
            ':notes'       => substr((string) $row['notes'], 0, 255),
        ]);
        if ($insert->rowCount() > 0) {
            giving_audit_log($db, (int) $db->lastInsertId(), 'created', 'Added to the ledger', $amount,
                substr((string) $row['description'], 0, 180));
            return 'saved';
        }
        return 'already';
    } catch (Exception $e) {
        return 'unavailable';
    }
}

/* ---------------------------------------------------------------------
 *  Service offering cleanup
 * ------------------------------------------------------------------ */

if (!function_exists('giving_service_offering_find')) {
    /** Find one service offering line, never another ledger row. */
    function giving_service_offering_find($db, $id)
    {
        $id = (int) $id;
        if ($id <= 0 || !($db instanceof PDO)) {
            return null;
        }
        try {
            $stmt = $db->prepare(
                "SELECT id, reference, description, payer_name, amount, txn_date,
                        category, status, channel, notes
                 FROM giving_transactions
                 WHERE id = :id AND source = 'cash' AND direction = 'in'
                   AND description LIKE 'Service offering%'
                 LIMIT 1"
            );
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('giving_service_offering_snapshot')) {
    /** A readable snapshot for the audit trail before the line changes. */
    function giving_service_offering_snapshot(array $row)
    {
        $detail = trim((string) ($row['description'] ?? ''));
        if ($detail === '') {
            $detail = 'Service offering';
        }
        if (trim((string) ($row['reference'] ?? '')) !== '') {
            $detail .= ' | ' . trim((string) $row['reference']);
        }
        if (trim((string) ($row['payer_name'] ?? '')) !== '') {
            $detail .= ' | Counted by ' . trim((string) $row['payer_name']);
        }
        $when = trim((string) ($row['txn_date'] ?? ''));
        if ($when !== '' && strtotime($when) !== false) {
            $detail .= ' | ' . date('j M Y', strtotime($when));
        }
        $detail .= ' | Cash ' . number_format((float) ($row['amount'] ?? 0), 2, '.', '');
        $detail .= ' | was ' . (string) ($row['status'] ?? '');
        $notes = trim((string) ($row['notes'] ?? ''));
        if ($notes !== '') {
            $detail .= ' | ' . $notes;
        }
        return substr($detail, 0, 1000);
    }
}

if (!function_exists('giving_service_offering_void')) {
    /**
     * Take one offering out of the totals without removing its ledger line.
     *
     * @return string voided|already|not_found|audit_unavailable|audit_failed|unavailable
     */
    function giving_service_offering_void($db, $id)
    {
        $row = giving_service_offering_find($db, $id);
        if (!$row) {
            return 'not_found';
        }
        if ((string) $row['status'] === 'excluded') {
            return 'already';
        }
        if (!giving_audit_ready($db)) {
            return 'audit_unavailable';
        }

        $detail = giving_service_offering_snapshot($row)
            . ' | Status ' . (string) $row['status'] . ' -> excluded; line kept in the ledger.';

        try {
            $db->beginTransaction();
            $update = $db->prepare(
                "UPDATE giving_transactions SET status = 'excluded'
                 WHERE id = :id AND status <> 'excluded'"
            );
            $update->execute([':id' => (int) $row['id']]);
            if ($update->rowCount() !== 1) {
                $db->rollBack();
                return 'already';
            }
            if (!giving_audit_log($db, (int) $row['id'], 'excluded', 'Voided service offering',
                (float) $row['amount'], $detail)) {
                $db->rollBack();
                return 'audit_failed';
            }
            $db->commit();
            return 'voided';
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return 'unavailable';
        }
    }
}

if (!function_exists('giving_service_offering_delete')) {
    /**
     * Remove one offering line after its deletion snapshot is safely written.
     *
     * @return string deleted|not_found|audit_unavailable|audit_failed|unavailable
     */
    function giving_service_offering_delete($db, $id)
    {
        $row = giving_service_offering_find($db, $id);
        if (!$row) {
            return 'not_found';
        }
        if (!giving_audit_ready($db)) {
            return 'audit_unavailable';
        }

        $detail = giving_service_offering_snapshot($row);

        try {
            $db->beginTransaction();
            if (!giving_audit_log($db, (int) $row['id'], 'deleted', 'Deleted service offering',
                (float) $row['amount'], $detail)) {
                $db->rollBack();
                return 'audit_failed';
            }
            $delete = $db->prepare("DELETE FROM giving_transactions WHERE id = :id");
            $delete->execute([':id' => (int) $row['id']]);
            if ($delete->rowCount() !== 1) {
                $db->rollBack();
                return 'unavailable';
            }
            $db->commit();
            return 'deleted';
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return 'unavailable';
        }
    }
}
