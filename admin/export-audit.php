<?php
/**
 * Export the accountability log as CSV.
 *
 * This is separate from the viewer: an auditor may hold audit.export without
 * audit.view or roles.manage. The export itself is written to the audit trail
 * before any bytes are sent, so an unrecorded export fails closed.
 */
include '../includes/connect.php';

if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header('location: sign-in.php');
    exit;
}

/* The trail contains actor, IP and before/after values. Never let a browser,
 * shared proxy or CDN keep a copy, even after the auditor signs out. */
admin_audit_no_cache_headers();

$filters = admin_audit_filter_state($_GET);
$result = admin_audit_build_export($db, $filters);

if (!$result['ok']) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo $result['message'] . "\n";
    exit;
}

$filename = 'audit-log-' . date('Y-m-d-His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
fpassthru($result['stream']);
fclose($result['stream']);
exit;
