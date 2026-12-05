<?php
/**
 * Which statement references are specific enough to identify one gift.
 *
 * Bank narrations such as "MPESA PAYMENT" or "TRANSFER" land in the reference
 * column of many exports. Treating them as a reference makes two separate
 * gifts of the same amount look like one, so they are ignored for dedupe and
 * fingerprinting: the line is kept, only the useless "reference" is dropped.
 */

function giving_reference_specific($reference)
{
    $ref = strtoupper(trim((string) $reference));
    $ref = trim(preg_replace('/\s+/', ' ', $ref));

    if ($ref === '' || strlen($ref) < 4) {
        return false;
    }

    $generic = [
        'MPESA', 'MPESA PAYMENT', 'MPESA PAYMENTS', 'MPESA TRANSFER', 'MPESA DEPOSIT',
        'MPESA PAYBILL', 'MPESA TILL', 'MPESA RECEIPT',
        'PAYMENT', 'PAYMENTS', 'PAYMENT RECEIVED', 'PAYMENT RECEIVED FROM',
        'TRANSFER', 'FUNDS TRANSFER', 'BANK TRANSFER', 'INWARD TRANSFER', 'OUTWARD TRANSFER',
        'DEPOSIT', 'CASH DEPOSIT', 'CHEQUE DEPOSIT', 'MOBILE MONEY', 'MOBILE PAYMENT',
        'WITHDRAWAL', 'WITHDRAWALS', 'CASH', 'CASH PAYMENT',
        'CHARGES', 'CHARGE', 'BANK CHARGES', 'BANK CHARGE', 'EXCISE', 'VAT',
        'PAYBILL', 'TILL', 'TILL PAYMENT', 'PAYBILL PAYMENT',
        'NARRATION', 'REFERENCE', 'REF', 'N/A', 'NA', 'NIL', 'NONE', 'UNKNOWN',
        'OTHER', 'MISC', 'MISCELLANEOUS', 'SALARY', 'CREDIT', 'DEBIT', 'CHEQUE',
    ];
    if (in_array($ref, $generic, true)) {
        return false;
    }

    // A run of one repeated character (XXXX, 000000) is a placeholder.
    if (preg_match('/^(.)\1+$/', $ref)) {
        return false;
    }

    // Too few distinct characters to point at one payment.
    if (count(array_unique(str_split($ref))) < 2) {
        return false;
    }

    return true;
}
