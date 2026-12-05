<?php
/**
 * Client billing retirement state.
 *
 * The billing pages and tables stay in place after retirement so the module
 * can be restored from a backup. These small helpers are loaded on every admin
 * request so the menu and route guard can close together.
 */

if (!function_exists('billing_module_pages')) {
    /** Every admin route owned by the client-billing module. */
    function billing_module_pages()
    {
        return [
            'quotes.php',
            'quote-edit.php',
            'save-quote.php',
            'quote-view.php',
            'quote-action.php',
            'quote-email.php',
            'billing-settings.php',
            'save-billing-settings.php',
        ];
    }
}

if (!function_exists('billing_module_rights')) {
    /** Rights that exist only for the client-billing module. */
    function billing_module_rights()
    {
        return ['billing.quotes', 'billing.pricing'];
    }
}

if (!function_exists('billing_module_retired')) {
    /**
     * Has the client-billing module been retired?
     *
     * Returns false when the billing schema is absent or the retirement flag
     * cannot be read, so a broken billing install never hides unrelated pages.
     */
    function billing_module_retired(PDO $db = null)
    {
        static $checked = false;
        static $retired = false;

        if (!$db instanceof PDO) {
            $db = $GLOBALS['db'] ?? null;
        }
        if (!$db instanceof PDO) {
            return false;
        }

        if ($checked) {
            return $retired;
        }
        $checked = true;

        try {
            $stmt = $db->query(
                "SELECT module_enabled FROM billing_settings WHERE id = 1 LIMIT 1"
            );
            $value = $stmt->fetchColumn();
            $retired = $value !== false && (int) $value === 0;
        } catch (Exception $e) {
            $retired = false;
        }
        return $retired;
    }
}

if (!function_exists('billing_module_restore_note')) {
    /** The operator-facing restore note used in CLI output and audit summaries. */
    function billing_module_restore_note($backupFile = '')
    {
        $note = 'Billing files and tables remain. Restore with '
            . 'php database/restore-billing.php';
        if ($backupFile !== '') {
            $note .= ' --backup="' . $backupFile . '"';
        }
        $note .= ' --confirm=RESTORE-BILLING; this sets billing_settings.module_enabled = 1.';
        return $note;
    }
}
