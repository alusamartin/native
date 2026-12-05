<?php
/**
 * A quotation, invoice or receipt as a PDF.
 *
 * The project ships no PDF library and the panel must run on a plain XAMPP
 * stack, so this writes the small subset of PDF that a business document
 * needs: A4 pages, the two standard Helvetica fonts and text. Nothing is
 * embedded, so the file stays around 15 KB and opens in every reader.
 *
 * The layout mirrors quote-view.php: issuer, recipient, package, priced
 * lines, totals and the terms that print. Keep the two in step when the
 * document gains a section.
 */

/**
 * Turn UTF-8 text into the WinAnsi bytes the PDF fonts expect.
 *
 * Arrows, em dashes and curly quotes are common in church names and terms;
 * transliteration keeps them readable instead of printing question marks.
 */
function billing_pdf_encode($text)
{
    $text = (string) $text;
    if (preg_match('//u', $text) !== 1) {
        return $text; // Already encoded (wrapping measures before rendering).
    }
    $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
    if ($converted === false) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    }
    if ($converted === false) {
        $converted = preg_replace('/[^\x20-\x7E]/', '?', $text);
    }
    return $converted;
}

/**
 * Standard Helvetica advance widths, in 1/1000 em.
 *
 * Exact for digits and punctuation, which is what makes the money columns
 * line up; close enough for prose, which is only measured to wrap lines.
 */
function billing_pdf_char_width($char)
{
    static $widths = [
        ' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889,
        '&' => 667, "'" => 191, '(' => 333, ')' => 333, '*' => 389, '+' => 584,
        ',' => 278, '-' => 333, '.' => 278, '/' => 278,
        '0' => 556, '1' => 556, '2' => 556, '3' => 556, '4' => 556,
        '5' => 556, '6' => 556, '7' => 556, '8' => 556, '9' => 556,
        ':' => 278, ';' => 278, '<' => 584, '=' => 584, '>' => 584, '?' => 556,
        '@' => 1015,
        'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611,
        'G' => 778, 'H' => 722, 'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556,
        'M' => 833, 'N' => 722, 'O' => 778, 'P' => 667, 'Q' => 778, 'R' => 722,
        'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667,
        'Y' => 667, 'Z' => 611,
        '[' => 278, '\\' => 278, ']' => 278, '^' => 469, '_' => 556, '`' => 333,
        'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556, 'f' => 278,
        'g' => 556, 'h' => 556, 'i' => 222, 'j' => 222, 'k' => 500, 'l' => 222,
        'm' => 833, 'n' => 556, 'o' => 556, 'p' => 556, 'q' => 556, 'r' => 333,
        's' => 500, 't' => 278, 'u' => 556, 'v' => 500, 'w' => 722, 'x' => 500,
        'y' => 500, 'z' => 500,
        '{' => 334, '|' => 260, '}' => 334, '~' => 584,
    ];
    return $widths[$char] ?? 556;
}

/** Width of encoded text, in points. */
function billing_pdf_width($text, $size)
{
    $text = (string) $text;
    $units = 0;
    $length = strlen($text);
    for ($i = 0; $i < $length; $i++) {
        $units += billing_pdf_char_width($text[$i]);
    }
    return ($units / 1000) * (float) $size;
}

/** Escape one string for a PDF literal. */
function billing_pdf_literal($text)
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $text);
}

/**
 * Break text into lines that fit a width, honouring explicit newlines.
 * Text is encoded first so measurement counts WinAnsi bytes, not UTF-8.
 */
function billing_pdf_wrap($text, $size, $maxWidth)
{
    $text = str_replace(["\r\n", "\r"], "\n", billing_pdf_encode($text));
    $lines = [];
    foreach (explode("\n", $text) as $paragraph) {
        $words = preg_split('/\s+/', trim($paragraph));
        if ($words === false || $words === ['']) {
            $lines[] = '';
            continue;
        }
        $line = '';
        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            if ($line !== '' && billing_pdf_width($candidate, $size) > $maxWidth) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }
    }
    return $lines;
}

/**
 * One A4 page set, built with text and rules.
 *
 * Usage is a cursor: text() draws at the current baseline and moves down;
 * textAt() draws anywhere without moving it. Everything is laid out by the
 * caller, so the document function stays readable.
 */
class BillingPdf
{
    const W = 595.28;
    const H = 841.89;
    const MARGIN = 56.0;

    private $pages = [];
    private $ops = '';
    private $y = 0.0;

    public function __construct()
    {
        $this->y = self::H - self::MARGIN;
    }

    public function left()
    {
        return self::MARGIN;
    }

    public function right()
    {
        return self::W - self::MARGIN;
    }

    public function width()
    {
        return self::W - 2 * self::MARGIN;
    }

    public function y()
    {
        return $this->y;
    }

    public function setY($y)
    {
        $this->y = (float) $y;
    }

    public function gap($points)
    {
        $this->y -= (float) $points;
    }

    public function newPage()
    {
        if (trim($this->ops) !== '') {
            $this->pages[] = $this->ops;
        }
        $this->ops = '';
        $this->y = self::H - self::MARGIN;
    }

    /** Start a new page when $height would cross the bottom margin. */
    public function ensure($height)
    {
        if ($this->y - (float) $height < self::MARGIN) {
            $this->newPage();
        }
    }

    public function text($text, $size = 10, $bold = false, $x = null, $align = 'left', $gray = 0.2)
    {
        $this->textAt($text, $x === null ? self::MARGIN : $x, $this->y, $size, $bold, $align, $gray);
        $this->y -= $size * 1.45;
    }

    public function textAt($text, $x, $y, $size = 10, $bold = false, $align = 'left', $gray = 0.2)
    {
        $encoded = billing_pdf_encode($text);
        $x = (float) $x;
        if ($align === 'right') {
            $x -= billing_pdf_width($encoded, $size);
        } elseif ($align === 'center') {
            $x -= billing_pdf_width($encoded, $size) / 2;
        }
        $this->ops .= 'BT /' . ($bold ? 'F2' : 'F1') . ' ' . $this->n($size) . ' Tf '
            . $this->n($gray) . ' g 1 0 0 1 ' . $this->n($x) . ' ' . $this->n($y) . ' Tm ('
            . billing_pdf_literal($encoded) . ") Tj ET\n";
    }

    /** A paragraph of wrapped lines at the cursor, with page breaks. */
    public function paragraph($text, $size = 8.5, $gray = 0.3, $x = null, $maxWidth = null)
    {
        $x = $x === null ? self::MARGIN : $x;
        $maxWidth = $maxWidth === null ? $this->width() : $maxWidth;
        foreach (billing_pdf_wrap($text, $size, $maxWidth) as $line) {
            $this->ensure($size * 1.5);
            $this->text($line, $size, false, $x, 'left', $gray);
        }
    }

    public function rule($gray = 0.7, $lineWidth = 0.7, $y = null)
    {
        $y = $y === null ? $this->y : (float) $y;
        $this->ops .= $this->n($lineWidth) . ' w ' . $this->n($gray) . ' G '
            . $this->n(self::MARGIN) . ' ' . $this->n($y) . ' m '
            . $this->n(self::W - self::MARGIN) . ' ' . $this->n($y) . " l S\n";
    }

    /** The finished file, with a real xref table so readers accept it. */
    public function output()
    {
        if (trim($this->ops) !== '') {
            $this->pages[] = $this->ops;
            $this->ops = '';
        }
        if (!$this->pages) {
            $this->pages[] = '';
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = [];
        $next = 5;
        $pageCount = count($this->pages);
        foreach ($this->pages as $stream) {
            $pageNum = $next++;
            $contentNum = $next++;
            $kids[] = $pageNum . ' 0 R';
            $objects[$pageNum] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
                . $this->n(self::W) . ' ' . $this->n(self::H) . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >>'
                . ' /Contents ' . $contentNum . ' 0 R >>';
            $objects[$contentNum] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . 'endstream';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pageCount . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= isset($offsets[$i])
                ? sprintf("%010d 00000 n \n", $offsets[$i])
                : "0000000000 65535 f \n";
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }

    /** PDF numbers: fixed precision, no locale-dependent commas. */
    private function n($value)
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    }
}

/**
 * Render one stored document. Mirrors quote-view.php's printed layout.
 */
function billing_document_pdf(PDO $db, array $doc)
{
    $settings = billing_settings_row($db);
    $issuer = billing_issuer($db, $settings);
    $items = billing_document_items($db, (int) $doc['id']);
    $type = (string) ($doc['doc_type'] ?? 'quote');
    $titles = ['quote' => 'Quotation', 'invoice' => 'Invoice', 'receipt' => 'Receipt', 'credit_note' => 'Credit note'];
    $title = $titles[$type] ?? 'Document';
    $isQuote = $type === 'quote';
    $isInvoice = $type === 'invoice';
    $isReceipt = $type === 'receipt';
    $isCredit = $type === 'credit_note';

    $total = (float) $doc['total'];
    $paid = (float) $doc['amount_paid'];
    $credits = $isInvoice ? billing_invoice_credits($db, (int) $doc['id']) : 0.0;
    $balance = $isInvoice ? billing_document_balance($db, $doc) : max(0, $total - $paid);
    $careMonths = max(1, (int) $doc['maintenance_months']);
    $firstYear = $total + (float) $doc['maintenance_fee'] * $careMonths;

    $pdf = new BillingPdf();
    $left = $pdf->left();
    $right = $pdf->right();
    $width = $pdf->width();

    /* Header: issuer on the left, title and reference on the right. */
    $top = BillingPdf::H - BillingPdf::MARGIN - 10;
    $pdf->textAt($issuer['name'] !== '' ? $issuer['name'] : 'Your studio name', $left, $top, 15, true);
    if ($issuer['tagline'] !== '') {
        $pdf->textAt($issuer['tagline'], $left, $top - 14, 8.3, false, 'left', 0.45);
    }
    $contact = array_filter([$issuer['address'], $issuer['phone'], $issuer['email']], function ($line) {
        return trim((string) $line) !== '';
    });
    $contactLines = billing_pdf_wrap(implode(' · ', $contact), 8.3, 280);
    foreach ($contactLines as $i => $line) {
        $pdf->textAt($line, $left, $top - 27 - $i * 10, 8.3, false, 'left', 0.35);
    }

    $pdf->textAt(strtoupper($title), $right, $top, 19, true, 'right');
    $pdf->textAt((string) $doc['reference'], $right, $top - 18, 10.5, true, 'right');
    $issued = $doc['issue_date'] ? date('j F Y', strtotime((string) $doc['issue_date'])) : date('j F Y');
    $pdf->textAt('Issued ' . $issued, $right, $top - 31, 8.3, false, 'right', 0.35);
    $metaBottom = $top - 31;
    if ($isQuote && !empty($doc['valid_until'])) {
        $metaBottom = $top - 42;
        $pdf->textAt('Valid until ' . date('j F Y', strtotime((string) $doc['valid_until'])), $right, $metaBottom, 8.3, false, 'right', 0.35);
    }
    $pdf->textAt(billing_status_label((string) $doc['status']), $right, $metaBottom - 13, 8.3, true, 'right', 0.25);

    $pdf->setY(min($top - 27 - count($contactLines) * 10, $metaBottom - 13) - 14);
    $pdf->rule(0.4, 1.1);
    $pdf->gap(20);

    /* Who it is for and what was bought. */
    $pdf->text('PREPARED FOR', 7.5, true, null, 'left', 0.55);
    $pdf->text((string) $doc['church_name'], 12, true);
    if (trim((string) $doc['church_location']) !== '') {
        $pdf->text((string) $doc['church_location'], 8.6, false, null, 'left', 0.4);
    }
    if (trim((string) $doc['contact_name']) !== '') {
        $pdf->text('Attn: ' . $doc['contact_name'], 8.6, false, null, 'left', 0.4);
    }
    $reach = array_filter([trim((string) $doc['contact_phone']), trim((string) $doc['contact_email'])], function ($line) {
        return $line !== '';
    });
    if ($reach) {
        $pdf->text(implode(' · ', $reach), 8.6, false, null, 'left', 0.4);
    }
    $pdf->gap(12);

    if ($isCredit) {
        $pdf->text('CREDIT AGAINST', 7.5, true, null, 'left', 0.55);
        $parent = (int) ($doc['parent_id'] ?? 0) > 0 ? billing_document_by_id($db, (int) $doc['parent_id']) : null;
        $pdf->text($parent ? (string) $parent['reference'] : 'Invoice', 11, true);
        if ($parent) {
            $pdf->text((string) $parent['church_name'], 8.6, false, null, 'left', 0.4);
        }
    } else {
        $pdf->text('PACKAGE', 7.5, true, null, 'left', 0.55);
        $pdf->text((string) $doc['tier_name'] !== '' ? (string) $doc['tier_name'] : 'Custom', 11, true);
        if ($isReceipt && !empty($doc['paid_at'])) {
            $paidLine = 'Paid ' . date('j F Y', strtotime((string) $doc['paid_at']))
                . ' · ' . ($doc['payment_method'] !== '' ? $doc['payment_method'] : 'Payment');
            if (trim((string) $doc['payment_reference']) !== '') {
                $paidLine .= ' · ' . $doc['payment_reference'];
            }
            $pdf->text($paidLine, 8.6, false, null, 'left', 0.4);
        } else {
            $pdf->text(billing_kes($doc['maintenance_fee']) . ' a month care plan', 8.6, false, null, 'left', 0.4);
            $pdf->text('Deposit to start ' . billing_kes($doc['deposit_amount']), 8.6, false, null, 'left', 0.4);
        }
    }
    $pdf->gap(16);

    /* Priced lines. */
    $qtyX = $right - 170;
    $unitX = $right - 100;
    $amountX = $right;
    $labelWidth = $qtyX - $left - 26;

    $pdf->textAt('WHAT IS INCLUDED', $left, $pdf->y(), 7.5, true, 'left', 0.55);
    $pdf->textAt('QTY', $qtyX, $pdf->y(), 7.5, true, 'right', 0.55);
    $pdf->textAt('UNIT', $unitX, $pdf->y(), 7.5, true, 'right', 0.55);
    $pdf->textAt('AMOUNT', $amountX, $pdf->y(), 7.5, true, 'right', 0.55);
    $pdf->gap(6);
    $pdf->rule(0.55, 0.9);
    $pdf->gap(12);

    foreach ($items as $item) {
        if (($item['kind'] ?? '') === 'maintenance') {
            continue;
        }
        $labelLines = billing_pdf_wrap((string) $item['label'], 9, $labelWidth);
        $detailLines = trim((string) $item['detail']) !== ''
            ? billing_pdf_wrap((string) $item['detail'], 7.8, $labelWidth)
            : [];
        $height = count($labelLines) * 13 + count($detailLines) * 9.8 + 6;
        $pdf->ensure($height);
        $rowTop = $pdf->y();
        $cursor = $rowTop;
        foreach ($labelLines as $line) {
            $pdf->textAt($line, $left, $cursor, 9, true);
            $cursor -= 13;
        }
        foreach ($detailLines as $line) {
            $pdf->textAt($line, $left, $cursor, 7.8, false, 'left', 0.45);
            $cursor -= 9.8;
        }
        $qty = (float) $item['qty'];
        $pdf->textAt($qty == 1 ? '1' : number_format($qty, 2), $qtyX, $rowTop, 9, false, 'right');
        $pdf->textAt(number_format((float) $item['unit_price'], 2), $unitX, $rowTop, 9, false, 'right');
        $pdf->textAt(number_format((float) $item['amount'], 2), $amountX, $rowTop, 9, false, 'right');
        $pdf->setY($rowTop - $height + 4);
        $pdf->rule(0.85, 0.5);
        $pdf->gap(6);
    }

    /* Totals. */
    $pdf->gap(8);
    $totalsX = $right - 230;
    $sum = function ($label, $value, $bold = false, $size = 8.8) use ($pdf, $totalsX, $right) {
        $pdf->textAt($label, $totalsX, $pdf->y(), $size, $bold);
        $pdf->textAt($value, $right, $pdf->y(), $size, $bold, 'right');
        $pdf->gap($size * 1.65);
    };
    $sum('Subtotal', billing_kes($doc['subtotal']));
    if ((float) $doc['discount_amount'] > 0) {
        $sum('Discount', '-' . billing_kes($doc['discount_amount']));
    }
    if ((float) $doc['vat_rate'] > 0) {
        $rate = rtrim(rtrim(number_format((float) $doc['vat_rate'], 2, '.', ''), '0'), '.');
        $sum('VAT at ' . $rate . '%', billing_kes($doc['vat_amount']));
    }
    $pdf->rule(0.2, 1.1);
    $pdf->gap(8);
    $sum($isCredit ? 'Credit total' : ($isReceipt ? 'Amount paid' : 'Total due'), billing_kes($total), true, 12);
    if ($isInvoice && $credits > 0) {
        $sum('Credit notes', '-' . billing_kes($credits));
    }
    if ($isInvoice || ($isQuote && $paid > 0)) {
        $sum('Received', billing_kes($paid));
        $sum('Balance', billing_kes($balance), true);
    }

    if ((float) $doc['maintenance_fee'] > 0) {
        $pdf->gap(10);
        $pdf->paragraph(
            'Ongoing care - ' . billing_kes($doc['maintenance_fee']) . ' a month for ' . $careMonths
            . ' month' . ($careMonths === 1 ? '' : 's') . ': hosting, SSL, backups, security updates, uptime'
            . ' monitoring and the support hours in this package. First year in all, build plus care: '
            . billing_kes($firstYear) . '.',
            8.4,
            0.3
        );
    }

    if (trim((string) $doc['notes']) !== '') {
        $pdf->gap(10);
        $pdf->paragraph(($isCredit ? 'Reason: ' : 'Note: ') . $doc['notes'], 8.4, 0.3);
    }

    $terms = $isReceipt ? (string) $settings['receipt_note'] : (string) $doc['terms'];
    if (trim($terms) !== '') {
        $pdf->gap(10);
        $pdf->paragraph($terms, 8.2, 0.4);
    }

    if ($isQuote) {
        $tier = billing_tier_by_key($db, (string) $doc['tier_key']);
        $includes = $tier ? billing_tier_includes($tier) : [];
        if ($includes) {
            $pdf->gap(14);
            $pdf->ensure(20);
            $pdf->text('WHAT THE ' . strtoupper((string) $doc['tier_name']) . ' PACKAGE COVERS', 7.5, true, null, 'left', 0.55);
            $pdf->gap(3);
            foreach ($includes as $line) {
                $pdf->paragraph('• ' . $line, 8, 0.35);
            }
        }
    }

    return $pdf->output();
}
