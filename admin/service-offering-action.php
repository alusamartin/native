<?php
/**
 * Void or delete one service offering.
 *
 * Void keeps the ledger line and marks it excluded, so the money leaves the
 * totals but the record stays. Delete removes the line only after a full
 * snapshot is written to giving_audit, so the ledger's deleted-lines trail
 * keeps the amount, wording and admin who removed it. Both actions fail closed
 * if the audit write cannot be made.
 */
include '../includes/connect.php';
require_once '../includes/giving-entry.php';

$back = admin_can('giving.offering') ? 'service-offering.php' : 'giving-transactions.php';

function service_offering_action_redirect($type, $message, $back)
{
    $_SESSION['as_flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $back);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $back);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    service_offering_action_redirect('error', 'Your session expired before anything was changed. Please try again.', $back);
}

$id = (int) ($_POST['id'] ?? 0);
$action = strtolower(trim((string) ($_POST['action'] ?? '')));
if ($id <= 0 || !in_array($action, ['void', 'delete'], true)) {
    service_offering_action_redirect('error', 'Choose a service offering and an action. Nothing was changed.', $back);
}

$result = $action === 'void'
    ? giving_service_offering_void($db, $id)
    : giving_service_offering_delete($db, $id);

if ($result === 'voided') {
    service_offering_action_redirect('success', 'Offering voided. The ledger line is kept, marked Excluded, and its history is intact.', $back);
}
if ($result === 'deleted') {
    service_offering_action_redirect('success', 'Offering deleted. Its amount, wording and your name are kept in the ledger deleted-lines trail.', $back);
}
if ($result === 'already') {
    service_offering_action_redirect('success', 'That offering is already voided. No changes were made.', $back);
}
if ($result === 'not_found') {
    service_offering_action_redirect('error', 'That ledger line is not a service offering, or it was already removed. Nothing was changed.', $back);
}
if ($result === 'audit_unavailable' || $result === 'audit_failed') {
    service_offering_action_redirect('error', 'The giving audit trail could not be written, so nothing was changed. Run database/giving-schema.sql, then try again.', $back);
}

service_offering_action_redirect('error', 'The offering could not be changed. Nothing was changed.', $back);
