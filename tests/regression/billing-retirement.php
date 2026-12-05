<?php
/**
 * Regression: the retirement manifest covers every billing page and right.
 *
 * This catches a new billing page being added to the route map without also
 * being closed by the retirement guard. No database or session is needed.
 *
 *   php tests/regression/billing-retirement.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This regression test runs from the command line only.\n");
}

require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/billing-state.php';

$assertions = 0;
$check = function ($condition, $message) use (&$assertions) {
    $assertions++;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
};

$routes = admin_route_permissions();
$pages = billing_module_pages();
$rights = billing_module_rights();

$check(count($pages) === count(array_unique($pages)), 'the retirement page list has no duplicates');
$check(count($rights) === count(array_unique($rights)), 'the retirement right list has no duplicates');

$billingRoutes = [];
foreach ($routes as $page => $permission) {
    if (in_array($permission, $rights, true)) {
        $billingRoutes[] = $page;
    }
}
sort($billingRoutes);
$sortedPages = $pages;
sort($sortedPages);
$check($billingRoutes === $sortedPages, 'every billing route is closed by the retirement manifest');

foreach ($rights as $right) {
    $check(isset(admin_permissions()[$right]), 'the retirement right exists: ' . $right);
    $check(in_array($routes['quotes.php'] ?? null, $rights, true), 'quotes uses a billing right');
}

$note = billing_module_restore_note('backup.json');
$check(strpos($note, 'module_enabled = 1') !== false, 'the restore note explains re-enabling');
$check(strpos($note, 'backup.json') !== false, 'the restore note names the backup');
$check(strpos($note, 'restore-billing.php') !== false, 'the restore note names the restore command');

echo "OK: {$assertions} assertions; billing routes, rights and restore note verified.\n";
