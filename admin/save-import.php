<?php
/**
 * Statement import handler.
 *
 *  action=preview  read the uploaded file and put the rows in the session
 *  action=commit   re-read the stored file and write the kept rows
 *  action=discard  forget the pending preview
 *
 * The file is re-read at commit time, so the ledger never trusts row data
 * that travelled through the browser â€” only the keep/category choices do.
 */
include '../includes/connect.php';
require_once '../includes/statement-parser.php';
require_once '../includes/giving-audit.php';
require_once '../includes/giving-reference.php';

if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: import-statements.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: import-statements.php?error=csrf");
    exit;
}

$action   = $_POST['action'] ?? '';
$adminName = (string) $_SESSION['SESS_FIRST_NAME'];
$allowedCategories = stmt_categories();

/* ------------------------------------------------------------------ */
if ($action === 'discard') {
    unset($_SESSION['stmt_preview']);
    header("location: import-statements.php");
    exit;
}

/* ------------------------------------------------------------------ */
if ($action === 'paste') {
    $text = trim((string) ($_POST['text'] ?? ''));
    if ($text === '') {
        header("location: import-statements.php?error=empty");
        exit;
    }
    if (strlen($text) > 200000) {
        header("location: import-statements.php?error=paste_size");
        exit;
    }

    $dir = dirname(__DIR__) . '/uploads/statements';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        header("location: import-statements.php?error=upload");
        exit;
    }

    // Pasted text is kept as a .txt statement so the commit step re-reads the
    // same file the preview came from, exactly like an upload.
    $storedName = date('Ymd_His') . '_paste_' . bin2hex(random_bytes(4)) . '.txt';
    $destination = $dir . '/' . $storedName;
    if (file_put_contents($destination, $text) === false) {
        header("location: import-statements.php?error=paste_save");
        exit;
    }

    $sourceHint = in_array($_POST['source'] ?? 'auto', ['auto', 'mpesa', 'bank'], true) ? $_POST['source'] : 'auto';
    $reading = stmt_read_statement($destination, 'Pasted statement.txt', $sourceHint);

    $_SESSION['stmt_preview'] = [
        'source'     => $reading['source'],
        'filename'   => 'Pasted statement',
        'stored'     => 'uploads/statements/' . $storedName,
        'hash'       => hash_file('sha256', $destination),
        'rows'       => $reading['rows'],
        'notes'      => $reading['notes'],
        'unread'     => $reading['unread'] ?? [],
        'created_at' => time(),
    ];

    header("location: import-statements.php?step=review");
    exit;
}

/* ------------------------------------------------------------------ */
if ($action === 'preview') {
    if (!isset($_FILES['statement']) || !is_array($_FILES['statement'])) {
        header("location: import-statements.php?error=missing");
        exit;
    }
    $file = $_FILES['statement'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        header("location: import-statements.php?error=" . (($file['error'] ?? 4) === UPLOAD_ERR_INI_SIZE ? 'size' : 'upload'));
        exit;
    }
    if ($file['size'] <= 0 || $file['size'] > stmt_max_bytes()) {
        header("location: import-statements.php?error=size");
        exit;
    }

    $original = (string) $file['name'];
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

    // PDFs are deliberately not read: a PDF export is a guess at a generator's
    // fonts and layout. The admin is pointed at CSV/text, or the paste box.
    if ($ext === 'pdf') {
        header("location: import-statements.php?error=pdf");
        exit;
    }
    if (!in_array($ext, stmt_allowed_extensions(), true)) {
        header("location: import-statements.php?error=type");
        exit;
    }

    // Everything accepted here has to be text we can actually read.
    $sample = (string) file_get_contents($file['tmp_name'], false, null, 0, 4096);
    if (strpos($sample, "\0") !== false) {
        header("location: import-statements.php?error=type");
        exit;
    }

    $dir = dirname(__DIR__) . '/uploads/statements';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        header("location: import-statements.php?error=upload");
        exit;
    }

    $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = $dir . '/' . $storedName;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        header("location: import-statements.php?error=upload");
        exit;
    }

    $sourceHint = in_array($_POST['source'] ?? 'auto', ['auto', 'mpesa', 'bank'], true) ? $_POST['source'] : 'auto';
    $reading = stmt_read_statement($destination, $original, $sourceHint);

    $_SESSION['stmt_preview'] = [
        'source'     => $reading['source'],
        'filename'   => substr($original, 0, 190),
        'stored'     => 'uploads/statements/' . $storedName,
        'hash'       => hash_file('sha256', $destination),
        'rows'       => $reading['rows'],
        'notes'      => $reading['notes'],
        'unread'     => $reading['unread'] ?? [],
        'created_at' => time(),
    ];

    header("location: import-statements.php?step=review");
    exit;
}

/* ------------------------------------------------------------------ */
if ($action === 'commit') {
    $preview = $_SESSION['stmt_preview'] ?? null;
    if (!$preview || empty($preview['stored'])) {
        header("location: import-statements.php?error=expired");
        exit;
    }

    $relative = (string) $preview['stored'];
    $absolute = dirname(__DIR__) . '/' . ltrim($relative, '/');
    if (!is_file($absolute)) {
        unset($_SESSION['stmt_preview']);
        header("location: import-statements.php?error=expired");
        exit;
    }

    // Re-read the file: the browser only tells us which rows to keep.
    $reading = stmt_read_statement($absolute, (string) $preview['filename'], (string) $preview['source']);
    $rows = $reading['rows'];

    $keep = $_POST['keep'] ?? [];
    $cats = $_POST['cat'] ?? [];
    if (!is_array($keep) || !is_array($cats)) {
        $keep = [];
        $cats = [];
    }

    $periodStart = null;
    $periodEnd = null;
    $totalAmount = 0.0;

    $insert = $db->prepare(
        "INSERT IGNORE INTO giving_transactions
            (import_id, source, channel, txn_date, reference, description, payer_name, payer_phone,
             account_ref, amount, direction, balance, category, status, fingerprint, notes)
         VALUES
            (:import_id, :source, :channel, :txn_date, :reference, :description, :payer_name, :payer_phone,
             :account_ref, :amount, :direction, :balance, :category, 'unreviewed', :fingerprint, '')"
    );

    $db->beginTransaction();
    try {
        $batch = $db->prepare(
            "INSERT INTO giving_imports (source, filename, stored_file, file_hash, imported_by)
             VALUES (:source, :filename, :stored, :hash, :by)"
        );
        $batch->execute([
            ':source'   => substr((string) $preview['source'], 0, 20),
            ':filename' => (string) $preview['filename'],
            ':stored'   => $relative,
            ':hash'     => (string) $preview['hash'],
            ':by'       => substr($adminName, 0, 100),
        ]);
        $importId = (int) $db->lastInsertId();

        $imported = 0;
        $duplicate = 0;
        $attempted = 0;

        // A contribution already typed in by hand with the same reference and
        // amount is the same money, so the statement line is skipped.
        $manualLook = $db->prepare(
            "SELECT id FROM giving_transactions
             WHERE reference = :ref AND amount = :amount AND direction = 'in' AND import_id IS NULL
               AND DATE(txn_date) = DATE(:day)
             LIMIT 1"
        );

        foreach ($rows as $index => $row) {
            if (!isset($keep[$index])) {
                continue;
            }
            $attempted++;

            $category = isset($cats[$index]) ? (string) $cats[$index] : '';
            if (!in_array($category, $allowedCategories, true)) {
                $category = $row['category'];
            }

            // Only a real reference can identify this money. A generic bank
            // narration ("MPESA PAYMENT") must never suppress a second gift.
            if (!empty($row['reference']) && giving_reference_specific($row['reference'])) {
                $manualLook->execute([
                    ':ref'    => substr((string) $row['reference'], 0, 80),
                    ':amount' => number_format((float) $row['amount'], 2, '.', ''),
                    ':day'    => substr((string) $row['txn_date'], 0, 10),
                ]);
                if ($manualLook->fetchColumn() !== false) {
                    $duplicate++;
                    continue;
                }
            }

            $insert->execute([
                ':import_id'   => $importId,
                ':source'      => substr((string) $preview['source'], 0, 20),
                ':channel'     => substr((string) $row['channel'], 0, 30),
                ':txn_date'    => $row['txn_date'],
                ':reference'   => substr((string) $row['reference'], 0, 80),
                ':description' => substr((string) $row['description'], 0, 255),
                ':payer_name'  => substr((string) $row['payer_name'], 0, 120),
                ':payer_phone' => substr((string) $row['payer_phone'], 0, 30),
                ':account_ref' => substr((string) $row['account_ref'], 0, 80),
                ':amount'      => number_format((float) $row['amount'], 2, '.', ''),
                ':direction'   => $row['direction'] === 'out' ? 'out' : 'in',
                ':balance'     => $row['balance'] === null ? null : number_format((float) $row['balance'], 2, '.', ''),
                ':category'    => $category,
                ':fingerprint' => $row['fingerprint'],
            ]);

            if ($insert->rowCount() > 0) {
                giving_audit_log($db, (int) $db->lastInsertId(), 'created',
                    'Imported from ' . $preview['filename'], (float) $row['amount'],
                    'Statement batch #' . $importId
                    . (!empty($row['reference']) ? ' | ' . $row['reference'] : ''));
                $imported++;
                if ($row['direction'] === 'in') {
                    $totalAmount += (float) $row['amount'];
                }
                $day = substr((string) $row['txn_date'], 0, 10);
                if ($periodStart === null || $day < $periodStart) {
                    $periodStart = $day;
                }
                if ($periodEnd === null || $day > $periodEnd) {
                    $periodEnd = $day;
                }
            } else {
                $duplicate++;
            }
        }

        $update = $db->prepare(
            "UPDATE giving_imports SET rows_detected = :detected, rows_imported = :imported,
                rows_duplicate = :dupes, total_amount = :total, period_start = :start, period_end = :end
             WHERE id = :id"
        );
        $update->execute([
            ':detected' => count($rows),
            ':imported' => $imported,
            ':dupes'    => $duplicate,
            ':total'    => number_format($totalAmount, 2, '.', ''),
            ':start'    => $periodStart,
            ':end'      => $periodEnd,
            ':id'       => $importId,
        ]);

        $db->commit();
    } catch (Exception $e) {
        $db->rollBack();
        header("location: import-statements.php?step=review&error=upload");
        exit;
    }

    unset($_SESSION['stmt_preview']);

    header("location: giving-transactions.php?imported=" . (int) $imported . "&dupes=" . (int) $duplicate);
    exit;
}

header("location: import-statements.php");
exit;
