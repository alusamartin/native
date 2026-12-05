<?php
/**
 * The pricing arithmetic behind a quote.
 *
 * Pure functions only: no database, no session. Run it after changing a tier
 * price, the VAT handling or the recommendation thresholds.
 *
 *   php tests/regression/billing-math.php
 */

require_once __DIR__ . '/../../includes/billing.php';

$passed = 0;
$failed = 0;

function check($label, $expected, $actual)
{
    global $passed, $failed;
    $ok = is_float($expected) || is_float($actual)
        ? abs((float) $expected - (float) $actual) < 0.005
        : $expected === $actual;
    if ($ok) {
        $passed++;
        echo "  ok   " . $label . "\n";
    } else {
        $failed++;
        echo "  FAIL " . $label . "\n";
        echo "       expected: " . var_export($expected, true) . "\n";
        echo "       actual:   " . var_export($actual, true) . "\n";
    }
}

echo "Billing arithmetic\n";

/* A Growth quote: 140,000 build, a 25,000 M-Pesa integration, 10,000 off, 16% VAT. */
$items = [
    ['kind' => 'build', 'amount' => 140000, 'unit_price' => 140000, 'monthly_fee' => 0],
    ['kind' => 'addon', 'amount' => 25000, 'unit_price' => 25000, 'monthly_fee' => 0],
    ['kind' => 'maintenance', 'amount' => 7500, 'unit_price' => 7500, 'monthly_fee' => 7500],
];
$t = billing_totals($items, 10000, 16, 50, 12);

check('build is the package fee', 140000.0, $t['build']);
check('extras are added', 25000.0, $t['addons']);
check('subtotal is build plus extras', 165000.0, $t['subtotal']);
check('discount is taken once', 10000.0, $t['discount']);
check('VAT is charged on the discounted amount', 24800.0, $t['vat']);
check('total is taxable plus VAT', 179800.0, $t['total']);
check('deposit is half the total', 89900.0, $t['deposit']);
check('care plan is monthly, not payable now', 7500.0, $t['monthly']);
check('first year is total plus twelve months care', 269800.0, $t['first_year']);

/* VAT inside a part payment: the receipts must add up to the invoice. */
$half = billing_vat_share(89900, 24800, 179800);
check('half an invoice carries half its VAT', 12400.0, $half['vat']);
check('the net part is the payment less its VAT', 77500.0, $half['subtotal']);
check('the receipt still totals the money received', 89900.0, $half['total']);

$secondHalf = billing_vat_share(89900, 24800, 179800);
check('two halves of VAT make the invoice VAT', 24800.0, $half['vat'] + $secondHalf['vat']);

$settling = billing_vat_share(89900, 24800, 179800, true, 12400);
check('the settling payment takes the VAT that is left', 12400.0, $settling['vat']);

/* A receipt issued before this rule carries no VAT. The closing payment has to
   make good its share, or the receipts would still be short of the invoice. */
$legacy = billing_vat_share(58000, 16000, 116000, true, 0);
check('a legacy zero-VAT receipt is made good on the settling payment', 16000.0, $legacy['vat']);
check('the settling receipt still totals the money received', 58000.0, $legacy['total']);
check('the settling receipt shows the money before VAT', 42000.0, $legacy['subtotal']);

$rounding = billing_vat_share(33333.33, 5000, 100000, true, 1666.67);
check('a settling payment absorbs the rounding', 3333.33, $rounding['vat']);

$noVat = billing_vat_share(50000, 0, 50000);
check('without VAT the part payment stays one line for the amount', 50000.0, $noVat['subtotal']);
check('without VAT the receipt carries no VAT', 0.0, $noVat['vat']);
check('without VAT the receipt totals the money received', 50000.0, $noVat['total']);

$overVat = billing_vat_share(100, 500, 100, true, 0);
check('VAT can never exceed the money received', 100.0, $overVat['vat']);
check('a fully VAT receipt has no net line', 0.0, $overVat['subtotal']);

/* Bad inputs must not produce a negative invoice. */
$clamped = billing_totals($items, 999999, 0, 50, 12);
check('a discount cannot exceed the subtotal', 0.0, $clamped['total']);
check('discount is clamped to the subtotal', 165000.0, $clamped['discount']);

$noMonths = billing_totals($items, 0, 0, 0, 0);
check('months below one fall back to one', 1, $noMonths['months']);
check('a zero deposit is allowed', 0.0, $noMonths['deposit']);

/* Recommendation: the bigger of complexity and size wins. */
$small = billing_recommend(80, ['sermons', 'events']);
check('a small church with a simple site gets Foundation', 'foundation', $small['tier']);

$ledger = billing_recommend(80, ['ledger']);
check('the ledger lifts a small church to Growth', 'growth', $ledger['tier']);

$officeRoles = billing_recommend(80, ['ledger', 'sms', 'roles']);
check('office roles and SMS need Ministry Pro', 'ministry_pro', $officeRoles['tier']);

$packageFit = billing_recommend(80, billing_tier_feature_defaults()['growth']);
check('a package covers its own feature list', 'growth', $packageFit['tier']);

$sizeOnly = billing_recommend(900, []);
check('900 members is at least Ministry Pro', 'ministry_pro', $sizeOnly['tier']);

$campus = billing_recommend(120, ['multi_campus']);
check('a second campus forces Multi-Campus', 'multi_campus', $campus['tier']);

$score = billing_feature_points(['ledger', 'roles', 'stream']);
check('points add up', 9, $score);

check('unknown features are ignored', 0, billing_feature_points(['nonsense']));
check('feature keys are filtered', ['ledger'], billing_clean_features(['ledger', 'nonsense', 'ledger']));

/* Affordability bands. */
$a = billing_affordability(180000, 600000);
check('180k against 7.2M a year is a stretch', 'stretch', $a['band']);
check('the ratio is a percentage of annual giving', 2.5, round($a['ratio'], 2));

$over = billing_affordability(180000, 450000);
check('the same 180k is too high against 5.4M', 'high', $over['band']);

$b = billing_affordability(120000, 900000);
check('small spend against strong giving is comfortable', 'comfortable', $b['band']);

$c = billing_affordability(400000, 200000);
check('a large spend against small giving is too high', 'high', $c['band']);

$d = billing_affordability(150000, 0);
check('no giving figure means unknown', 'unknown', $d['band']);
check('no ratio without a figure', null, $d['ratio']);

/* Package defaults. */
$tiers = billing_default_tiers();
check('there are four packages', 4, count($tiers));
check('packages are ordered smallest first', 'foundation', $tiers[0]['tier_key']);
check('the top package is multi-campus', 'multi_campus', $tiers[3]['tier_key']);
check('prices rise with each package', true, $tiers[0]['build_fee'] < $tiers[1]['build_fee']
    && $tiers[1]['build_fee'] < $tiers[2]['build_fee']
    && $tiers[2]['build_fee'] < $tiers[3]['build_fee']);
check('each package lists what is included', true, count(billing_tier_includes($tiers[0])) >= 8);

echo "\n" . ($failed === 0 ? 'OK' : 'FAILED') . ": {$passed} assertions";
if ($failed > 0) {
    echo ", {$failed} failed";
}
echo "\n";
exit($failed === 0 ? 0 : 1);
