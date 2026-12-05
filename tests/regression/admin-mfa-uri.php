<?php
/**
 * Regression: the authenticator URI labels the account as Church Office while
 * keeping the secret and TOTP parameters exactly as before.
 *
 * Run from the project root:
 *   php tests/regression/admin-mfa-uri.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This regression test runs from the command line only.\n");
}

require_once __DIR__ . '/../../includes/admin-mfa.php';

$assertions = 0;
$check = function ($condition, $message) use (&$assertions) {
    $assertions++;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
};

$secret = 'JBSWY3DPEHPK3PXP';
$uri = admin_mfa_otpauth_uri('admin', $secret);

$check(admin_mfa_issuer() === 'Church Office', 'the issuer is Church Office');
$check(
    preg_match('~^otpauth://totp/([^?]+)\?(.+)$~', $uri, $parts) === 1,
    'the URI has an otpauth TOTP label and query: ' . $uri
);

$label = rawurldecode($parts[1]);
parse_str($parts[2], $query);

$check($label === 'Church Office:admin', 'the label is Church Office followed by the account');
$check(($query['issuer'] ?? null) === 'Church Office', 'the issuer parameter is Church Office');
$check(($query['secret'] ?? null) === $secret, 'the secret parameter is unchanged');
$check(($query['algorithm'] ?? null) === 'SHA1', 'the algorithm is still SHA1');
$check(($query['digits'] ?? null) === '6', 'the code length is still six digits');
$check(($query['period'] ?? null) === '30', 'the time step is still 30 seconds');
$check(count($query) === 5, 'the URI has only the five expected parameters');

echo "OK: {$assertions} assertions; Church Office label and TOTP parameters verified.\n";
