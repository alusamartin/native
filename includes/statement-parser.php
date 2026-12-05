<?php
/**
 * Giving statement reader.
 *
 * Turns an M-Pesa or bank statement into rows that all share one structure,
 * whichever way the money arrived. Nothing here writes to the database — the
 * admin screens decide what to keep.
 *
 * Supported input
 *   .csv / .tsv  M-Pesa CSV export and most bank exports (headers detected)
 *   .txt         plain-text statement, including text pasted into the admin
 *
 * PDFs are not read. Asking a generator's fonts and layout to give up exact
 * amounts is guesswork, so a statement that only exists as a PDF is pasted in
 * as text on the import screen and read by these same readers.
 */

require_once __DIR__ . '/giving-reference.php';

/** Upload rules shared by the import screen and its handler. */
function stmt_allowed_extensions()
{
    return ['csv', 'tsv', 'txt'];
}

function stmt_max_bytes()
{
    return 8388608; // 8 MB
}

/** The categories every imported row is sorted into. */
function stmt_categories()
{
    return [
        'Tithe', 'Offering', 'Seed', 'First-Fruits', 'Sacrifice', 'Thanksgiving',
        'Building Fund', 'Missions', 'Welfare', 'Youth & Children', 'Pledge',
        'Other', 'Bank Charges', 'Uncategorised',
    ];
}

function stmt_channel_labels()
{
    return [
        'mpesa_paybill' => 'M-Pesa Paybill',
        'mpesa_till'    => 'M-Pesa Till',
        'mpesa'         => 'M-Pesa',
        'bank'          => 'Bank',
        'cash'          => 'Cash',
    ];
}

/* ---------------------------------------------------------------------
 *  Entry point
 * ------------------------------------------------------------------ */

/**
 * Read one uploaded statement.
 *
 * @param string $path        Absolute path to the file on disk.
 * @param string $originalName Original filename, used for the extension.
 * @param string $sourceHint  auto|mpesa|bank
 * @return array{source:string,rows:array,raw:string,notes:array}
 */
function stmt_read_statement($path, $originalName = '', $sourceHint = 'auto')
{
    $ext = strtolower(pathinfo($originalName !== '' ? $originalName : $path, PATHINFO_EXTENSION));
    $binary = @file_get_contents($path);
    if ($binary === false || $binary === '') {
        return ['source' => 'mpesa', 'rows' => [], 'raw' => '', 'notes' => ['That file could not be read.'], 'unread' => []];
    }

    $notes = [];

    if ($ext === 'pdf') {
        return [
            'source' => 'mpesa',
            'rows'   => [],
            'raw'    => '',
            'notes'  => ['PDFs are not read. Upload a CSV or text export, or paste the statement text on the import screen.'],
            'unread' => [],
        ];
    }

    if ($ext === 'csv' || $ext === 'tsv') {
        $parsed = stmt_parse_csv($binary);
        $rows = $parsed['rows'];
        // A bank export often carries M-Pesa paybill credits inside it. The batch
        // records where the statement came from, so an explicit choice wins; the
        // per-row channel still says how each gift was actually paid. Only auto
        // guesses from the rows themselves.
        $explicitSource = in_array($sourceHint, ['mpesa', 'bank'], true);
        $source = $explicitSource ? $sourceHint : 'bank';
        if (!$explicitSource) {
            foreach ($rows as $r) {
                if (strpos((string) ($r['channel'] ?? ''), 'mpesa') === 0) {
                    $source = 'mpesa';
                    break;
                }
            }
        }
        if (!$rows) {
            $notes[] = 'No money rows were found. Check that the file has a date, a description and an amount column.';
        }
        if ($parsed['unread']) {
            $notes[] = count($parsed['unread']) . ' row' . (count($parsed['unread']) === 1 ? '' : 's') . ' had an amount but no readable date. They are listed below.';
        }
        return [
            'source' => $source,
            'rows'   => $rows,
            'raw'    => stmt_normalise_text($binary),
            'notes'  => $notes,
            'unread' => stmt_unread_lines($parsed['unread']),
        ];
    }

    $text = stmt_normalise_text($binary);
    $parsed = stmt_parse_text($text, $sourceHint);
    return ['source' => $parsed['source'], 'rows' => $parsed['rows'], 'raw' => $text, 'notes' => $parsed['notes'], 'unread' => $parsed['unread']];
}

/**
 * Choose between the M-Pesa and bank line readers for a block of text.
 *
 * @return array{source:string,rows:array,notes:array}
 */
function stmt_parse_text($text, $sourceHint = 'auto')
{
    $text = stmt_normalise_text($text);
    $mpesa = stmt_parse_mpesa($text);
    $bank  = stmt_parse_bank($text);

    if ($sourceHint === 'mpesa' && $mpesa['rows']) {
        $picked = $mpesa;
        $source = 'mpesa';
    } elseif ($sourceHint === 'bank' && $bank['rows']) {
        $picked = $bank;
        $source = 'bank';
    } elseif ($mpesa['rows'] && count($mpesa['rows']) >= count($bank['rows'])) {
        $picked = $mpesa;
        $source = 'mpesa';
    } else {
        $picked = $bank;
        $source = 'bank';
    }

    $rows = $picked['rows'];
    $unread = stmt_unread_lines($picked['unread']);

    $notes = [];
    if (!$rows) {
        $notes[] = 'No money lines were found. Each row needs a date, a description and an amount.';
    }
    if ($unread) {
        $notes[] = count($unread) . ' line' . (count($unread) === 1 ? '' : 's')
            . ' looked like a statement entry but could not be read. They are listed below, so nothing is dropped quietly.';
    }

    return ['source' => $source, 'rows' => $rows, 'notes' => $notes, 'unread' => $unread];
}

/** Clean, de-duplicate and cap the lines a reader could not turn into rows. */
function stmt_unread_lines(array $lines)
{
    $clean = [];
    foreach ($lines as $line) {
        $line = trim(preg_replace('/\s+/', ' ', (string) $line));
        if ($line === '') {
            continue;
        }
        $line = substr($line, 0, 200);
        if (isset($clean[$line])) {
            continue;
        }
        $clean[$line] = true;
        if (count($clean) >= 40) {
            break;
        }
    }

    return array_keys($clean);
}

/* ---------------------------------------------------------------------
 *  CSV
 * ------------------------------------------------------------------ */

/**
 * Read a CSV/TSV statement. Headers are found by name, so an M-Pesa export
 * and a bank export land in the same structure.
 */
function stmt_parse_csv($binary)
{
    $binary = stmt_normalise_newlines($binary);
    $lines = explode("\n", $binary);
    $first = $lines[0] ?? '';

    $delim = ',';
    $best = 0;
    foreach ([',', ';', "\t", '|'] as $candidate) {
        $count = substr_count($first, $candidate);
        if ($count > $best) {
            $best = $count;
            $delim = $candidate;
        }
    }

    $handle = fopen('php://temp', 'r+');
    fwrite($handle, $binary);
    rewind($handle);

    $matrix = [];
    $guard = 0;
    while (($row = fgetcsv($handle, 0, $delim)) !== false) {
        $matrix[] = array_map(function ($cell) {
            return trim((string) $cell);
        }, $row);
        if (++$guard > 20000) {
            break;
        }
    }
    fclose($handle);

    $headerAt = -1;
    $map = [];
    $limit = min(count($matrix), 30);
    for ($i = 0; $i < $limit; $i++) {
        $candidate = stmt_map_columns($matrix[$i]);
        if (isset($candidate['date']) && (isset($candidate['credit']) || isset($candidate['debit']))) {
            $headerAt = $i;
            $map = $candidate;
            break;
        }
    }

    if ($headerAt < 0) {
        return stmt_parse_positional_csv($matrix);
    }

    $rows = [];
    $seq = [];
    $unread = [];
    for ($i = $headerAt + 1; $i < count($matrix); $i++) {
        $cells = $matrix[$i];
        $filled = 0;
        foreach ($cells as $cell) {
            if ($cell !== '') {
                $filled++;
            }
        }
        if ($filled < 2) {
            continue;
        }

        $when = stmt_parse_datetime(stmt_get_cell($cells, $map, 'date'));
        if ($when === null) {
            continue; // repeated header, total line, blank spacer
        }

        $creditRaw = stmt_get_cell($cells, $map, 'credit');
        $debitRaw  = stmt_get_cell($cells, $map, 'debit');
        $credit = stmt_amount($creditRaw);
        $debit  = stmt_amount($debitRaw);
        if ($credit <= 0 && $debit <= 0) {
            // Money in a column the reader could not turn into a number: keep
            // the row for the review screen instead of dropping it silently.
            if (($creditRaw !== '' && $credit === null) || ($debitRaw !== '' && $debit === null)) {
                $unread[] = implode(' | ', $cells);
            }
            continue;
        }

        $status = stmt_get_cell($cells, $map, 'status');
        if ($status !== '' && !preg_match('/completed|success|posted|cleared|paid/i', $status)) {
            continue; // failed or reversed money is not giving
        }

        $desc = stmt_get_cell($cells, $map, 'description');
        if ($status !== '') {
            $desc = trim($desc . ' ' . $status);
        }
        $ref = stmt_get_cell($cells, $map, 'reference');
        $isMpesa = ($ref !== '' && preg_match('/^[A-Z0-9]{8,12}$/', strtoupper($ref)))
            || preg_match('/paybill|till|mpesa/i', $desc);

        $rows[] = stmt_finish_row([
            'txn_date'    => $when,
            'reference'   => $ref !== '' ? substr($ref, 0, 80) : '',
            'description' => substr($desc, 0, 250),
            'amount'      => $credit > 0 ? $credit : $debit,
            'direction'   => $credit > 0 ? 'in' : 'out',
            'balance'     => stmt_amount(stmt_get_cell($cells, $map, 'balance')),
            'channel'     => $isMpesa ? 'mpesa_paybill' : 'bank',
        ], $desc, $seq);
    }
    return ['rows' => $rows, 'unread' => $unread];
}

/** Match header cells to the fields we store. */
function stmt_map_columns(array $cells)
{
    $map = [];
    $rules = [
        'date'        => ['completion time', 'transaction date', 'value date', 'posting date', 'date'],
        'description' => ['details', 'description', 'narrative', 'narration', 'particulars', 'transaction details', 'remarks'],
        'reference'   => ['receipt no', 'receipt', 'reference', 'transaction id', 'cheque', 'ref no'],
        'credit'      => ['paid in', 'credit', 'deposit', 'money in'],
        'debit'       => ['withdrawn', 'debit', 'withdrawal', 'money out'],
        'balance'     => ['balance'],
        'status'      => ['transaction status', 'status'],
    ];
    foreach ($cells as $index => $cell) {
        $slug = stmt_slug($cell);
        if ($slug === '') {
            continue;
        }
        foreach ($rules as $field => $keys) {
            if (isset($map[$field])) {
                continue;
            }
            foreach ($keys as $key) {
                if (strpos($slug, stmt_slug($key)) !== false) {
                    $map[$field] = $index;
                    break 2;
                }
            }
        }
    }
    return $map;
}

function stmt_slug($value)
{
    return trim(preg_replace('/[^a-z0-9 ]+/', ' ', strtolower((string) $value)));
}

function stmt_get_cell(array $cells, array $map, $field)
{
    if (!isset($map[$field])) {
        return '';
    }
    return trim((string) ($cells[$map[$field]] ?? ''));
}

/** A CSV with no usable header: read date-first rows left to right. */
function stmt_parse_positional_csv(array $matrix)
{
    $rows = [];
    $seq = [];
    $unread = [];
    foreach ($matrix as $cells) {
        $cells = array_values(array_filter($cells, function ($cell) {
            return trim($cell) !== '';
        }));
        if (count($cells) < 3) {
            continue;
        }

        $when = null;
        $dateAt = -1;
        for ($i = 0; $i < min(3, count($cells)); $i++) {
            $when = stmt_parse_datetime($cells[$i]);
            if ($when !== null) {
                $dateAt = $i;
                break;
            }
        }
        if ($when === null) {
            $unread[] = implode(' | ', $cells);
            continue;
        }

        $nums = [];
        foreach ($cells as $cell) {
            if (preg_match('/^\s*-?[\d,]+\.\d{2}\s*$/', $cell)) {
                $nums[] = stmt_amount($cell);
            }
        }
        if (!$nums) {
            continue;
        }
        $amount = (float) $nums[0];
        $desc = (string) ($cells[$dateAt + 1] ?? '');

        $rows[] = stmt_finish_row([
            'txn_date'    => $when,
            'reference'   => '',
            'description' => substr($desc, 0, 250),
            'amount'      => abs($amount),
            'direction'   => $amount < 0 ? 'out' : 'in',
            'balance'     => count($nums) > 1 ? (float) $nums[count($nums) - 1] : null,
            'channel'     => 'bank',
        ], $desc, $seq);
    }
    return ['rows' => $rows, 'unread' => $unread];
}

/* ---------------------------------------------------------------------
 *  M-Pesa statements (PDF text and .txt)
 * ------------------------------------------------------------------ */

function stmt_parse_mpesa($text)
{
    $rows = [];
    $seq = [];
    $unread = [];
    $previousBalance = null;

    foreach (explode("\n", $text) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (!preg_match('/\b([A-Z0-9]{8,12})\b\s+(\d{4}-\d{2}-\d{2})\s+(\d{1,2}:\d{2}(?::\d{2})?)\s+(.+)$/i', $line, $m)) {
            // A completed-looking line the row pattern did not fit: keep it so
            // the review screen can show what was missed.
            if (preg_match('/\b(completed|success|cleared)\b/i', $line) || preg_match('/\d{4}-\d{2}-\d{2}/', $line)) {
                if (preg_match('/\d[\d,]*\.\d{2}/', $line)) {
                    $unread[] = $line;
                }
            }
            continue;
        }
        $reference = strtoupper($m[1]);
        $rest = trim($m[4]);

        if (!preg_match('/\b(completed|success|cleared|failed|reversed|cancelled)\b/i', $rest, $statusMatch)) {
            continue;
        }
        if (!preg_match('/completed|success|cleared/i', $statusMatch[1])) {
            continue;
        }

        $amounts = [];
        if (preg_match_all('/\b\d+(?:,\d{3})*\.\d{2}\b/', $rest, $amountMatch)) {
            foreach ($amountMatch[0] as $raw) {
                $amounts[] = (float) stmt_amount($raw);
            }
        }
        if (!$amounts) {
            $unread[] = $line;
            continue;
        }

        $balance = (float) $amounts[count($amounts) - 1];
        $movement = count($amounts) >= 2 ? abs((float) $amounts[count($amounts) - 2]) : abs((float) $amounts[0]);

        $direction = 'in';
        $amount = $movement !== 0.0 ? $movement : abs($balance);
        if ($previousBalance !== null) {
            $delta = $balance - $previousBalance;
            if ($delta < -0.005) {
                $direction = 'out';
                $amount = abs($delta);
            } elseif ($delta > 0.005) {
                $direction = 'in';
                $amount = abs($delta);
            }
        } elseif (preg_match('/\b(withdraw|withdrawn|charge|paid to|sent to)\b/i', $rest) && !preg_match('/received from|from\b/i', $rest)) {
            $direction = 'out';
        }

        $description = preg_replace('/\b\d+(?:,\d{3})*\.\d{2}\b/', ' ', $rest);
        $description = preg_replace('/\b(completed|success|cleared|failed|reversed|cancelled)\b/i', ' ', $description);
        $description = trim(preg_replace('/\s+/', ' ', $description));

        if ($amount <= 0) {
            $unread[] = $line;
            $previousBalance = $balance;
            continue;
        }

        $rows[] = stmt_finish_row([
            'txn_date'    => stmt_parse_datetime($m[2] . ' ' . $m[3]),
            'reference'   => $reference,
            'description' => substr($description, 0, 250),
            'amount'      => $amount,
            'direction'   => $direction,
            'balance'     => $balance,
            'channel'     => stmt_mpesa_channel($description),
        ], $description, $seq);

        $previousBalance = $balance;
    }
    return ['rows' => $rows, 'unread' => $unread];
}

function stmt_mpesa_channel($description)
{
    if (preg_match('/\btill\b/i', $description)) {
        return 'mpesa_till';
    }
    if (preg_match('/paybill|pay bill/i', $description)) {
        return 'mpesa_paybill';
    }
    return 'mpesa';
}

/* ---------------------------------------------------------------------
 *  Bank statements (PDF text and .txt)
 * ------------------------------------------------------------------ */

function stmt_parse_bank($text)
{
    $rows = [];
    $seq = [];
    $unread = [];
    $previousBalance = null;
    $datePattern = '/^(\d{1,2}[\/.\-]\d{1,2}[\/.\-]\d{2,4}|\d{4}-\d{2}-\d{2}|\d{1,2}\s+[A-Za-z]{3,9}\s+\d{2,4})\s+(.+)$/';

    foreach (explode("\n", $text) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (!preg_match($datePattern, $line, $m)) {
            continue;
        }
        $when = stmt_parse_datetime($m[1]);
        if ($when === null) {
            if (preg_match('/\d[\d,]*[.,]\d{2}/', $m[2])) {
                $unread[] = $line;
            }
            continue;
        }
        $rest = trim($m[2]);

        $amounts = [];
        if (preg_match_all('/(?<![\d.])(\d{1,3}(?:,\d{3})+\.\d{2}|\d+\.\d{2})(?![\d])/', $rest, $amountMatch)) {
            foreach ($amountMatch[0] as $raw) {
                $amounts[] = (float) stmt_amount($raw);
            }
        }
        if (!$amounts) {
            $unread[] = $line;
            continue;
        }

        if (count($amounts) >= 3) {
            $balance = (float) $amounts[count($amounts) - 1];
            $amount = abs((float) $amounts[count($amounts) - 2]);
        } elseif (count($amounts) === 2) {
            $amount = abs((float) $amounts[0]);
            $balance = (float) $amounts[1];
        } else {
            $amount = abs((float) $amounts[0]);
            $balance = null;
        }
        if ($amount <= 0) {
            $unread[] = $line;
            continue;
        }

        $description = preg_replace('/(?<![\d.])(\d{1,3}(?:,\d{3})+\.\d{2}|\d+\.\d{2})(?![\d])/', ' ', $rest);
        $description = trim(preg_replace('/\s+/', ' ', $description));
        if ($description === '' || preg_match('/^(total|brought|carried|opening|closing|balance b\/f)/i', $description)) {
            continue;
        }

        $direction = 'in';
        if (preg_match('/\b(dr|debit|withdrawn|withdrawal|withdrew)\b/i', $description) && !preg_match('/\bcr\b/i', $description)) {
            $direction = 'out';
        } elseif (preg_match('/\b(charge|excise|fee|levy|commission|vat)\b/i', $description)) {
            $direction = 'out';
        } elseif ($previousBalance !== null && $balance !== null) {
            $delta = $balance - $previousBalance;
            if ($delta < -0.005) {
                $direction = 'out';
                $amount = abs($delta);
            } elseif ($delta > 0.005) {
                $direction = 'in';
                $amount = abs($delta);
            }
        }

        $reference = '';
        if (preg_match('/\b([A-Z0-9]{6,20})\b/', $description, $refMatch)) {
            $reference = $refMatch[1];
        }

        $rows[] = stmt_finish_row([
            'txn_date'    => $when,
            'reference'   => $reference,
            'description' => substr($description, 0, 250),
            'amount'      => $amount,
            'direction'   => $direction,
            'balance'     => $balance,
            'channel'     => 'bank',
        ], $description, $seq);

        if ($balance !== null) {
            $previousBalance = $balance;
        }
    }
    return ['rows' => $rows, 'unread' => $unread];
}

/* ---------------------------------------------------------------------
 *  One uniform row
 * ------------------------------------------------------------------ */

/**
 * Fill in the shared shape every imported line takes.
 *
 * @param array $row  Parsed fields.
 * @param string $description Text to read the payer and category from.
 * @param array $seq  Reference counter for rows without a bank reference.
 * @return array
 */
function stmt_finish_row(array $row, $description, array &$seq)
{
    $description = trim(preg_replace('/\s+/', ' ', (string) $description));
    $row['description'] = isset($row['description']) && $row['description'] !== ''
        ? $row['description']
        : substr($description, 0, 250);
    $row['payer_name']  = stmt_extract_name($description);
    $row['payer_phone'] = stmt_extract_phone($description);
    $row['account_ref'] = stmt_extract_account($description);
    $row['amount']      = round((float) ($row['amount'] ?? 0), 2);
    $row['direction']   = ($row['direction'] ?? 'in') === 'out' ? 'out' : 'in';
    $row['category']    = stmt_categorise($description, $row['direction']);
    $row['reference']   = trim((string) ($row['reference'] ?? ''));
    // "MPESA PAYMENT" is a narration, not a reference. Keeping it would make
    // two separate gifts of the same amount collide on their fingerprint.
    if (!giving_reference_specific($row['reference'])) {
        $row['reference'] = '';
    }
    $row['txn_date']    = $row['txn_date'] ?? date('Y-m-d H:i:s');
    $row['balance']     = isset($row['balance']) ? (float) $row['balance'] : null;
    $row['channel']     = $row['channel'] ?? 'bank';

    // Fingerprint: the same money must never be counted twice, even when the
    // same statement is uploaded again next month.
    $key = $row['reference'] !== ''
        ? $row['reference'] . '|' . $row['txn_date'] . '|' . $row['amount'] . '|' . $row['direction']
        : $row['txn_date'] . '|' . $row['amount'] . '|' . $row['direction'] . '|' . stmt_slug($description);
    if ($row['reference'] === '') {
        $seq[$key] = ($seq[$key] ?? 0) + 1;
        $key .= '#' . $seq[$key];
    }
    $row['fingerprint'] = hash('sha256', $key);

    return $row;
}

function stmt_extract_phone($description)
{
    if (preg_match('/(?:\+?254|0)?\s*(7\d{8}|1\d{8})\b/', $description, $m)) {
        return '0' . $m[1];
    }
    return '';
}

function stmt_extract_name($description)
{
    $text = (string) $description;

    if (preg_match('/\b(\d{9,12})\b/', $text, $m, PREG_OFFSET_CAPTURE)) {
        $offset = $m[0][1];
        $length = strlen($m[0][0]);

        $before = trim(substr($text, 0, $offset), " -.:,;");
        $before = preg_replace('/^\+?254\s*/', '', $before);
        $before = trim(preg_replace('/\s+/', ' ', $before), " -.:,;");
        if ($before !== '' && !preg_match('/^[\d\s]+$/', $before)) {
            return stmt_clean_name($before);
        }

        $after = substr($text, $offset + $length);
        $after = preg_replace('/\.(.*)$/s', '', $after);
        $after = preg_replace('/\b(paybill|pay bill|till|account|mpesa|sent|received)\b.*$/i', '', $after);
        $after = trim(preg_replace('/\s+/', ' ', $after), " -.:,;");
        if ($after !== '' && !preg_match('/^[\d\s]+$/', $after)) {
            return stmt_clean_name($after);
        }
    }

    $fallback = preg_replace('/\b(completed|cleared|success|failed|paybill|pay bill|till|account|mpesa)\b.*$/i', '', $text);
    return stmt_clean_name((string) $fallback);
}

function stmt_clean_name($name)
{
    $name = preg_replace('/\b\d{4,}\b/', ' ', (string) $name);
    $name = preg_replace('/[^A-Za-z .\'\-]+/', ' ', $name);
    $name = trim(preg_replace('/\s+/', ' ', $name), " -.:,;");
    if ($name === '' || strlen($name) < 3) {
        return '';
    }
    return substr($name, 0, 120);
}

function stmt_extract_account($description)
{
    if (preg_match('/\b(?:paybill|pay bill|till)\s*(?:no\.?)?\s*[:#-]?\s*(\d{4,8})/i', $description, $m)) {
        return $m[1];
    }
    if (preg_match('/\baccount\s*(?:no\.?)?\s*[:#-]?\s*([A-Za-z0-9\/-]{2,20})/i', $description, $m)) {
        return $m[1];
    }
    return '';
}

/* ---------------------------------------------------------------------
 *  Categories
 * ------------------------------------------------------------------ */

/**
 * Sort a statement line into a giving category from its wording.
 * Anything unrecognised is imported as "Uncategorised" so a person decides,
 * rather than the reader quietly guessing.
 */
function stmt_categorise($description, $direction = 'in')
{
    $text = strtolower((string) $description);

    if ($direction === 'out') {
        if (preg_match('/charge|excise|levy|commission|\bfee\b|\bvat\b|utility|airtime|bundle|sms/', $text)) {
            return 'Bank Charges';
        }
    }

    $rules = [
        'First-Fruits'     => '/first[\s-]?fruit/',
        'Building Fund'    => '/building|construction|architect|\broof\b|\bpews?\b|development fund/',
        'Missions'         => '/mission|outreach|evangel|\bsouls?\b|crusade/',
        'Welfare'          => '/welfare|benevolen|mercy|\bfood\b|hunger|funeral|bereave|hospital|medical/',
        'Youth & Children' => '/youth|\bteen|children|sunday school|\bkids\b|\bvbs\b|\bcamp\b/',
        'Thanksgiving'     => '/thanksgiving|shukrani|harvest/',
        'Tithe'            => '/tithe|zaka|\btenth\b|10\s?%/',
        'Offering'         => '/offering|sadaka|sacrific|donation|contribution/',
        'Seed'             => '/\bseed\b|mbegu/',
        'Pledge'           => '/pledge|ahadi/',
    ];

    foreach ($rules as $category => $pattern) {
        if (preg_match($pattern, $text)) {
            return $category;
        }
    }
    return 'Uncategorised';
}

/* ---------------------------------------------------------------------
 *  Small helpers
 * ------------------------------------------------------------------ */

function stmt_amount($raw)
{
    $value = trim((string) $raw);
    if ($value === '' || $value === '-' || $value === '--') {
        return null;
    }
    $negative = (bool) preg_match('/^\(.*\)$/', $value) || strpos($value, '-') === 0;
    $value = preg_replace('/[^0-9.]/', '', $value);
    if ($value === '' || $value === '.' || !preg_match('/\d/', $value)) {
        return null;
    }
    $number = (float) $value;
    return $negative ? -$number : $number;
}

function stmt_parse_datetime($raw)
{
    $value = trim(preg_replace('/\s+/', ' ', (string) $raw));
    if ($value === '') {
        return null;
    }
    $value = preg_replace('/(\d)[Tt](\d)/', '$1 $2', $value);

    $formats = [
        'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd/m/Y H:i:s', 'd/m/Y H:i',
        'd-m-Y H:i:s', 'd-m-Y H:i', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'd-m-y',
        'Y/m/d', 'j/n/Y H:i', 'd M Y H:i', 'd M Y', 'j M Y H:i', 'j M Y',
        'M j, Y', 'M j Y', 'j F Y', 'F j, Y', 'jS M Y',
    ];
    foreach ($formats as $format) {
        $dt = DateTime::createFromFormat('!' . $format, $value);
        if ($dt === false) {
            continue;
        }
        $errors = DateTime::getLastErrors();
        if (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0)) {
            continue;
        }
        $year = (int) $dt->format('Y');
        if ($year < 2000 || $year > 2100) {
            continue;
        }
        return $dt->format('Y-m-d H:i:s');
    }
    return null;
}

/** Clean up spacing and the number fragments a PDF split apart. */
function stmt_normalise_text($text)
{
    $text = stmt_normalise_newlines($text);
    $text = preg_replace('/[\x{00A0}\x{202F}]/u', ' ', $text);
    $text = preg_replace('/[–—]/u', '-', $text);
    $text = preg_replace('/(?<=\d)\s*([.,])\s*(?=\d)/', '$1', $text);
    $text = preg_replace('/[ ]{2,}/', ' ', $text);
    return $text;
}

function stmt_normalise_newlines($text)
{
    return str_replace(["\r\n", "\r", "\xEF\xBB\xBF"], ["\n", "\n", ''], (string) $text);
}
