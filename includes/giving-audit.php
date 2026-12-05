<?php
/**
 * Who changed a giving ledger line, and when.
 *
 * Every line in the ledger carries its own history: created (by import, by
 * hand, by a pledge or by a service offering sheet), edited, excluded from the
 * totals, restored, or deleted. A deleted line keeps its last snapshot here, so
 * money cannot leave the books without a name and a timestamp against it.
 *
 * Logging never breaks the action it describes: if the table is missing the
 * helpers return quietly rather than failing a save.
 */

/** Is the history table installed? */
function giving_audit_ready($db)
{
    try {
        $db->query("SELECT 1 FROM giving_audit LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/** The signed-in admin, or "System" for anything done without a session. */
function giving_audit_actor()
{
    $name = trim((string) ($_SESSION['SESS_FIRST_NAME'] ?? ''));
    return $name !== '' ? substr($name, 0, 100) : 'System';
}

function giving_audit_ip()
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/**
 * Write one history entry.
 *
 * @param string     $action created|edited|excluded|restored|deleted
 * @param string     $summary one line for the ledger, e.g. "Edited in the ledger"
 * @param float|null $amount the line's amount at the time, so a deleted row keeps its figure
 * @param string     $detail what exactly changed
 */
function giving_audit_log($db, $txnId, $action, $summary, $amount = null, $detail = '')
{
    $txnId = (int) $txnId;
    if ($txnId <= 0) {
        return false;
    }

    $allowed = ['created', 'edited', 'excluded', 'restored', 'deleted'];
    if (!in_array($action, $allowed, true)) {
        $action = 'edited';
    }

    try {
        $stmt = $db->prepare(
            "INSERT INTO giving_audit (txn_id, action, summary, detail, amount, actor, ip)
             VALUES (:txn, :action, :summary, :detail, :amount, :actor, :ip)"
        );
        $stmt->execute([
            ':txn'     => $txnId,
            ':action'  => $action,
            ':summary' => substr(trim((string) $summary), 0, 255),
            ':detail'  => substr(trim((string) $detail), 0, 1000),
            ':amount'  => $amount === null ? null : number_format((float) $amount, 2, '.', ''),
            ':actor'   => giving_audit_actor(),
            ':ip'      => giving_audit_ip(),
        ]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}
