<?php
/**
 * Roles and rights for the church admin.
 *
 * A church office is not one person. The pastor should not have to understand
 * statement imports, the ushers should not see the ledger, and the media team
 * should not be able to change the paybill. This file gives every admin account
 * one role, and every role an explicit list of rights.
 *
 * How it is enforced
 *   includes/connect.php calls admin_guard_request() for any request whose
 *   script sits directly in /admin/. That single gate covers pages and handlers
 *   alike, including ones added later, so a missing check on a new page fails
 *   closed instead of quietly opening the books.
 *
 * The route map below is the only place that decides which right a page needs.
 * Rights are stored per role as a JSON list of keys in `roles.permissions`.
 *
 * Safety rules built in
 *   - The System Administrator role is locked: its rights cannot be edited and
 *     it cannot be deleted.
 *   - Nobody can grant a role more rights than they hold themselves, so a
 *     church administrator cannot quietly promote themselves.
 *   - The last System Administrator cannot be deleted or moved to another role.
 */

require_once __DIR__ . '/db-runtime.php';
require_once __DIR__ . '/admin-audit.php';
require_once __DIR__ . '/admin-mfa.php';

/* ---------------------------------------------------------------------
 *  The rights a church can hand out
 * ------------------------------------------------------------------ */

/** Rights grouped for the role editor, in the order an office meets them. */
function admin_permission_groups()
{
    $groups = [
        'Overview' => [
            'dashboard.view' => 'Open the dashboard and help pages',
            'media.manage'   => 'Upload and reuse images in the media library',
        ],
        'Website content' => [
            'content.manage'    => 'Edit page copy, welcome note, about and programmes',
            'settings.manage'   => 'Church details, paybill, till and site theme',
            'news.manage'       => 'Write, edit and publish news',
            'events.manage'     => 'Create and edit events',
            'rsvp.manage'       => 'See and remove event RSVPs',
            'gallery.manage'    => 'Photo gallery',
            'sermons.manage'    => 'Sermons, including drafts',
            'exco.manage'       => 'Leadership team',
            'ministries.manage' => 'Ministries and home groups',
            'joins.manage'      => 'Ministry join requests',
        ],
        'Church life' => [
            'messages.manage'    => 'Contact and visit messages',
            'prayer.manage'      => 'Prayer requests',
            'testimonies.manage' => 'Testimonies, including approval',
            'connect.manage'     => 'Next-step requests (membership, baptism, counselling)',
            'messaging.manage'   => 'Send SMS broadcasts and use the outreach dashboard',
            'subscribers.manage' => 'Newsletter list and export',
        ],
        'Giving' => [
            'giving.offering' => 'Count a Sunday service offering',
            'giving.record'   => 'Record a contribution by hand',
            'giving.import'   => 'Upload or paste a statement',
            'giving.ledger'   => 'Open the giving ledger and its audit trail',
            'giving.edit'     => 'Correct, exclude or delete ledger lines',
            'giving.export'   => 'Export the ledger as CSV',
            'giving.report'   => 'Open and print the monthly giving report',
            'pledges.manage'  => 'Pledges and confirmations',
        ],
        'Client billing' => [
            'billing.quotes'  => 'Prepare quotes, raise invoices and issue receipts',
            'billing.pricing' => 'Change the package price list, VAT and payment terms',
        ],
        'Administration' => [
            'users.manage' => 'Add and edit admin users',
            'roles.manage' => 'Create roles and change what each role may do',
            'audit.view'   => 'Open the accountability log',
            'audit.export' => 'Export the accountability log as CSV',
        ],
    ];

    if (function_exists('billing_module_retired') && billing_module_retired()) {
        unset($groups['Client billing']);
    }

    return $groups;
}

/** Flat right key => ['group' => ..., 'label' => ...]. */
function admin_permissions()
{
    static $flat = null;
    if ($flat !== null) {
        return $flat;
    }
    $flat = [];
    foreach (admin_permission_groups() as $group => $rights) {
        foreach ($rights as $key => $label) {
            $flat[$key] = ['group' => $group, 'label' => $label];
        }
    }
    return $flat;
}

function admin_permission_label($key)
{
    $all = admin_permissions();
    return $all[$key]['label'] ?? $key;
}

/**
 * Rights whose removal needs a deliberate second look in the role editor.
 *
 * Key => the work the role loses. This is a warning list, not a lock: the
 * System Administrator can still remove them after confirming the impact.
 */
function admin_critical_permissions()
{
    return [
        'messaging.manage' => 'Outreach, SMS broadcasts and the outreach dashboard',
        'giving.edit' => 'Correcting, excluding or deleting giving ledger lines',
        'users.manage' => 'Adding and editing admin accounts',
        'roles.manage' => 'Changing roles and what each role may do',
    ];
}

function admin_valid_permissions(array $keys)
{
    $valid = array_keys(admin_permissions());
    $clean = [];
    foreach ($keys as $key) {
        $key = trim((string) $key);
        if (in_array($key, $valid, true) && !in_array($key, $clean, true)) {
            $clean[] = $key;
        }
    }
    return $clean;
}

/* ---------------------------------------------------------------------
 *  The credentials an account signs in with
 * ------------------------------------------------------------------ */

/**
 * Why this username is not usable, or an empty string when it is.
 *
 * The rules exist because a username is the login identifier: whitespace,
 * typos and near-duplicates are the usual reason somebody cannot get in.
 */
function admin_username_problem($username)
{
    $username = (string) $username;
    if (trim($username) === '') {
        return 'Give the account a username.';
    }
    if ($username !== trim($username)) {
        return 'A username cannot begin or end with a space.';
    }
    if (strlen($username) < 3) {
        return 'A username needs at least 3 characters.';
    }
    if (strlen($username) > 45) {
        return 'A username can be at most 45 characters long.';
    }
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $username)) {
        return 'A username may only use letters, numbers, dots, dashes and underscores.';
    }
    return '';
}

/**
 * Why this password is not usable, or an empty string when it is.
 *
 * @param string $password The password as submitted — never trimmed.
 * @param bool   $required False when blank simply means "keep the current one".
 */
function admin_password_problem($password, $required = true)
{
    $password = (string) $password;
    if ($password === '') {
        return $required ? 'Choose a password of at least 10 characters.' : '';
    }
    if (strlen($password) < 10) {
        return 'Choose a password of at least 10 characters. Three unrelated words is an easy way to make it long.';
    }
    if (strlen($password) > 255) {
        return 'That password is too long. Use 255 characters or fewer.';
    }
    return '';
}

/** Why this email is not usable, or an empty string when it is (or is blank). */
function admin_email_problem($email)
{
    $email = trim((string) $email);
    if ($email === '') {
        return '';
    }
    if (strlen($email) > 190) {
        return 'That email address is too long.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'That does not look like an email address.';
    }
    return '';
}

/**
 * Is this username already taken by another account?
 *
 * The comparison follows the column's collation, so "Admin" and "admin" are
 * the same username — exactly what the unique index enforces.
 */
function admin_username_taken(PDO $db, $username, $exceptId = 0)
{
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM table_admin
         WHERE username = :username AND id <> :except"
    );
    $stmt->execute([
        ':username' => (string) $username,
        ':except'   => (int) $exceptId,
    ]);
    return (int) $stmt->fetchColumn() > 0;
}


/* ---------------------------------------------------------------------
 *  Which right does each admin page need?
 * ------------------------------------------------------------------ */

/**
 * Page or handler file name => the right it needs.
 *
 * A file that is not listed is refused, so a new admin page is private until
 * somebody decides who should see it.
 */
function admin_route_permissions()
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map = [
        /* Overview */
        'index.php' => 'dashboard.view',
        'help.php'  => 'dashboard.view',
        'media.php' => 'media.manage',

        /* Website content */
        'site-content.php'      => 'content.manage',
        'save-site-content.php' => 'content.manage',
        'add-welcome.php'       => 'content.manage',
        'save-welcome.php'      => 'content.manage',
        'add-about.php'         => 'content.manage',
        'save-about.php'        => 'content.manage',
        'add-program.php'       => 'content.manage',
        'save-programs.php'     => 'content.manage',
        'settings.php'          => 'settings.manage',
        'save-setting.php'      => 'settings.manage',
        'compose-news.php'      => 'news.manage',
        'add-news.php'          => 'news.manage',
        'save-news.php'         => 'news.manage',
        'all-news.php'          => 'news.manage',
        'edit-news.php'         => 'news.manage',
        'update-news.php'       => 'news.manage',
        'deletenews.php'        => 'news.manage',
        'add-event.php'         => 'events.manage',
        'save-event.php'        => 'events.manage',
        'all-events.php'        => 'events.manage',
        'edit-event.php'        => 'events.manage',
        'update-event.php'      => 'events.manage',
        'delete-event.php'      => 'events.manage',
        'manage-event-rsvps.php' => 'rsvp.manage',
        'delete-event-rsvp.php'  => 'rsvp.manage',
        'add-photo.php'         => 'gallery.manage',
        'save-photo.php'        => 'gallery.manage',
        'all-photos.php'        => 'gallery.manage',
        'delete-photo.php'      => 'gallery.manage',
        'add-sermon.php'        => 'sermons.manage',
        'save-sermon.php'       => 'sermons.manage',
        'manage-sermons.php'    => 'sermons.manage',
        'edit-sermon.php'       => 'sermons.manage',
        'update-sermon.php'     => 'sermons.manage',
        'delete-sermon.php'     => 'sermons.manage',
        'series.php'            => 'sermons.manage',
        'save-series.php'       => 'sermons.manage',
        'add-exco.php'          => 'exco.manage',
        'save-exco.php'         => 'exco.manage',
        'all-excos.php'         => 'exco.manage',
        'edit-exco.php'         => 'exco.manage',
        'update-exco.php'       => 'exco.manage',
        'delete-exco.php'       => 'exco.manage',
        'add-ministry.php'      => 'ministries.manage',
        'save-ministry.php'     => 'ministries.manage',
        'manage-ministries.php' => 'ministries.manage',
        'edit-ministry.php'     => 'ministries.manage',
        'update-ministry.php'   => 'ministries.manage',
        'delete-ministry.php'   => 'ministries.manage',
        'ministry-joins.php'    => 'joins.manage',

        /* Church life */
        'manage-messages.php'   => 'messages.manage',
        'contact.php'           => 'messages.manage',
        'update-message.php'    => 'messages.manage',
        'delete-message.php'    => 'messages.manage',
        'manage-prayers.php'    => 'prayer.manage',
        'update-prayer.php'     => 'prayer.manage',
        'delete-prayer.php'     => 'prayer.manage',
        'manage-testimonies.php' => 'testimonies.manage',
        'update-testimony.php'   => 'testimonies.manage',
        'delete-testimony.php'   => 'testimonies.manage',
        'manage-connect.php'    => 'connect.manage',
        'update-connect.php'    => 'connect.manage',
        'delete-connect.php'    => 'connect.manage',
        'manage-subscribers.php'     => 'subscribers.manage',
        'resend-confirmation.php'    => 'subscribers.manage',
        'delete-subscriber.php'      => 'subscribers.manage',
        'export-subscribers.php' => 'subscribers.manage',
        'messaging.php'          => 'messaging.manage',
        'send-messaging.php'     => 'messaging.manage',
        'manage-sms-optouts.php' => 'messaging.manage',
        'remove-sms-optout.php'  => 'messaging.manage',
        'save-messaging-settings.php' => 'settings.manage',
        'newsletter.php'         => 'subscribers.manage',
        'send-newsletter.php'    => 'subscribers.manage',
        'newsletter-history.php' => 'subscribers.manage',
        'newsletter-send.php'    => 'subscribers.manage',

        /* Giving */
        'service-offering.php'        => 'giving.offering',
        'save-service-offering.php'   => 'giving.offering',
        'service-offering-action.php' => 'giving.edit',
        'record-contribution.php'   => 'giving.record',
        'save-contribution.php'     => 'giving.record',
        'import-statements.php'     => 'giving.import',
        'save-import.php'           => 'giving.import',
        'giving-transactions.php'   => 'giving.ledger',
        'update-transaction.php'    => 'giving.edit',
        'delete-transaction.php'    => 'giving.edit',
        'export-transactions.php'   => 'giving.export',
        'giving-report.php'         => 'giving.report',
        'manage-pledges.php'        => 'pledges.manage',
        'update-pledge.php'         => 'pledges.manage',
        'delete-pledge.php'         => 'pledges.manage',
        'confirm-contribution.php'  => 'pledges.manage',

        /* Client billing */
        'quotes.php'               => 'billing.quotes',
        'quote-edit.php'           => 'billing.quotes',
        'save-quote.php'           => 'billing.quotes',
        'quote-view.php'           => 'billing.quotes',
        'quote-action.php'         => 'billing.quotes',
        'quote-email.php'          => 'billing.quotes',
        'billing-settings.php'     => 'billing.pricing',
        'save-billing-settings.php' => 'billing.pricing',

        /* Administration */
        'adminlist.php'   => 'users.manage',
        'add-admin.php'   => 'users.manage',
        'save-admin.php'  => 'users.manage',
        'edit-admin.php'  => 'users.manage',
        'update-admin.php' => 'users.manage',
        'delete-admin.php' => 'users.manage',
        'roles.php'       => 'roles.manage',
        'save-role.php'   => 'roles.manage',
        'delete-role.php' => 'roles.manage',
        'admin-audit.php' => 'audit.view',
        'export-audit.php' => 'audit.export',
        'security.php' => 'dashboard.view',
        'confirm-delete-admin.php' => 'users.manage',
        'confirm-delete-role.php' => 'roles.manage',
    ];

    return $map;
}

/** The right a page needs, or null when the page is not mapped. */
function admin_permission_for($file)
{
    $file = basename((string) $file);
    $file = preg_replace('/[?#].*$/', '', $file); // "site-content.php#services"
    $map = admin_route_permissions();
    return $map[$file] ?? null;
}

/* ---------------------------------------------------------------------
 *  The roles a Kenyan church office actually uses
 * ------------------------------------------------------------------ */

function admin_default_roles()
{
    $all = array_keys(admin_permissions());

    return [
        'super_admin' => [
            'name' => 'System Administrator',
            'description' => 'Full access, including admin users and roles. Keep this to one or two trusted people.',
            'permissions' => $all,
            'system' => true,
        ],
        'senior_pastor' => [
            'name' => 'Senior Pastor',
            'description' => 'Oversight of preaching, care and the public site. Sees the giving report but does not enter money.',
            'permissions' => [
                'dashboard.view', 'media.manage', 'sermons.manage', 'events.manage', 'rsvp.manage',
                'messages.manage', 'prayer.manage', 'testimonies.manage', 'connect.manage',
                'messaging.manage', 'giving.ledger', 'giving.report',
            ],
            'system' => false,
        ],
        'church_administrator' => [
            'name' => 'Church Administrator',
            'description' => 'Runs the office: website, events, people, settings and admin users. Can follow up pledges but not import statements.',
            'permissions' => [
                'dashboard.view', 'media.manage', 'content.manage', 'settings.manage', 'news.manage',
                'events.manage', 'rsvp.manage', 'gallery.manage', 'sermons.manage', 'exco.manage',
                'ministries.manage', 'joins.manage', 'messages.manage', 'prayer.manage',
                'testimonies.manage', 'connect.manage', 'messaging.manage', 'subscribers.manage',
                'giving.ledger', 'giving.report', 'pledges.manage', 'billing.quotes', 'users.manage',
            ],
            'system' => false,
        ],
        'finance_officer' => [
            'name' => 'Finance Officer / Treasurer',
            'description' => 'Owns the books: offerings, imports, ledger, corrections, pledges and the monthly report.',
            'permissions' => [
                'dashboard.view', 'giving.offering', 'giving.record', 'giving.import',
                'giving.ledger', 'giving.edit', 'giving.export', 'giving.report', 'pledges.manage',
            ],
            'system' => false,
        ],
        'ushering' => [
            'name' => 'Ushering & Counting',
            'description' => 'Counts the Sunday cash and declares M-Pesa and till totals. Cannot see or change the ledger.',
            'permissions' => ['dashboard.view', 'giving.offering'],
            'system' => false,
        ],
        'media_team' => [
            'name' => 'Media & Communications',
            'description' => 'Sermons, news, events, photos and the website copy. No giving, no settings, no users.',
            'permissions' => [
                'dashboard.view', 'media.manage', 'content.manage', 'news.manage',
                'events.manage', 'gallery.manage', 'sermons.manage',
            ],
            'system' => false,
        ],
        'ministry_leader' => [
            'name' => 'Ministry Leader',
            'description' => 'Looks after one ministry: its page, its join requests and the RSVPs for its events.',
            'permissions' => [
                'dashboard.view', 'media.manage', 'ministries.manage', 'joins.manage',
                'rsvp.manage', 'events.manage',
            ],
            'system' => false,
        ],
        'church_secretary' => [
            'name' => 'Church Secretary',
            'description' => 'Front desk: messages, next steps, prayer, newsletter, pledge follow-up and RSVPs.',
            'permissions' => [
                'dashboard.view', 'media.manage', 'messages.manage', 'connect.manage',
                'prayer.manage', 'messaging.manage', 'subscribers.manage', 'pledges.manage', 'rsvp.manage',
            ],
            'system' => false,
        ],
    ];
}

/* ---------------------------------------------------------------------
 *  Permission additions for roles that already exist
 * ------------------------------------------------------------------ */

/**
 * Rights introduced after a role was first seeded.
 *
 * A fresh install gets these from admin_default_roles(). An existing install
 * already has its roles, so it needs an explicit, one-time addition. Each
 * entry lists only the newly introduced right and the built-in role slugs that
 * should receive it. It never re-seeds a role, so a name, description or any
 * other right an administrator changed stays exactly as it is.
 *
 * Keep the migration key stable once it has shipped. Add a new key for each
 * later right instead of editing an old one.
 */
function admin_permission_migrations()
{
    return [
        '2026-12-04-messaging-manage' => [
            'description' => 'Add the outreach right introduced with the messaging dashboard.',
            'grants' => [
                'super_admin'          => ['messaging.manage'],
                'senior_pastor'        => ['messaging.manage'],
                'church_administrator' => ['messaging.manage'],
                'church_secretary'     => ['messaging.manage'],
            ],
        ],
        '2026-12-04-audit-permissions' => [
            'description' => 'Add the read-only audit log and export rights.',
            'grants' => [
                'super_admin' => ['audit.view', 'audit.export'],
            ],
        ],
        '2026-12-04-billing-quotes' => [
            'description' => 'Give the Church Administrator the quoting right its default already lists. Pricing stays with billing.pricing.',
            'grants' => [
                'church_administrator' => ['billing.quotes'],
            ],
        ],
    ];
}

/**
 * Apply each pending permission migration once, recording it when done.
 *
 * The record is the safety property that lets an administrator remove the
 * right later: the migration has already run, so it will not put it back.
 * Existing JSON is preserved; only the listed permission is appended when it
 * is absent. A role whose JSON cannot be decoded is left untouched.
 *
 * @return string[] Keys of the migrations applied during this call.
 */
function admin_apply_permission_migrations(PDO $db)
{
    $db->exec("CREATE TABLE IF NOT EXISTS `role_permission_migrations` (
        `migration`  varchar(100) NOT NULL,
        `applied_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`migration`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    admin_audit_install_schema($db);

    $applied = [];
    $catalogue = admin_permissions();

    foreach (admin_permission_migrations() as $migration => $definition) {
        $check = $db->prepare(
            "SELECT 1 FROM `role_permission_migrations` WHERE `migration` = :migration LIMIT 1"
        );
        $check->execute([':migration' => $migration]);
        if ($check->fetchColumn()) {
            continue;
        }

        $db->beginTransaction();
        $changes = [];
        try {
            foreach ($definition['grants'] as $slug => $permissions) {
                $find = $db->prepare(
                    "SELECT * FROM roles WHERE slug = :slug LIMIT 1"
                );
                $find->execute([':slug' => $slug]);
                $role = $find->fetch(PDO::FETCH_ASSOC);
                if (!$role) {
                    continue;
                }

                $keys = json_decode((string) $role['permissions'], true);
                if (!is_array($keys)) {
                    // Do not replace a malformed list with a guessed one.
                    continue;
                }

                $before = admin_audit_role_snapshot($role);
                $keys = array_values($keys);
                $changed = false;
                foreach ($permissions as $permission) {
                    if (!isset($catalogue[$permission])) {
                        throw new RuntimeException(
                            'Unknown permission in role migration ' . $migration . ': ' . $permission
                        );
                    }
                    if (!in_array($permission, $keys, true)) {
                        $keys[] = $permission;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $update = $db->prepare(
                        "UPDATE roles SET permissions = :permissions WHERE id = :id"
                    );
                    $update->execute([
                        ':permissions' => json_encode($keys),
                        ':id' => (int) $role['id'],
                    ]);

                    $afterRole = $role;
                    $afterRole['permissions'] = json_encode($keys);
                    $after = admin_audit_role_snapshot($afterRole);
                    $changes[] = [
                        'id' => (int) $role['id'],
                        'label' => (string) $role['name'],
                        'before' => $before,
                        'after' => $after,
                        'added' => array_values(array_diff($after['permissions'], $before['permissions'])),
                    ];
                }
            }

            // The unique key settles two requests racing on the same migration.
            // Audit entries belong in this transaction: if one cannot be written,
            // the role changes and the migration record must roll back together.
            foreach ($changes as $change) {
                if (!admin_audit_log($db, [
                    'action' => 'role.permissions_migrated',
                    'entity_id' => $change['id'],
                    'entity_label' => $change['label'],
                    'summary' => 'Added default right(s): ' . implode(', ', $change['added']),
                    'before' => $change['before'],
                    'after' => $change['after'],
                    'actor' => ['id' => null, 'name' => 'System', 'username' => 'migration'],
                ])) {
                    throw new RuntimeException('Could not audit permission migration ' . $migration);
                }
            }

            $record = $db->prepare(
                "INSERT IGNORE INTO `role_permission_migrations` (`migration`) VALUES (:migration)"
            );
            $record->execute([':migration' => $migration]);
            $db->commit();
            $applied[] = $migration;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    return $applied;
}

/* ---------------------------------------------------------------------
 *  Schema
 * ------------------------------------------------------------------ */

/**
 * Quote a SQL identifier after checking it against a whitelist.
 *
 * SHOW statements cannot take a placeholder, so the name has to go into the
 * query directly. Restricting it to plain identifier characters keeps that
 * safe: callers only ever pass their own literal table names.
 */
function admin_sql_identifier($name)
{
    $name = (string) $name;
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new InvalidArgumentException('Unsafe SQL identifier.');
    }
    return '`' . $name . '`';
}

/**
 * The declared type of a column, or null when the table/column is missing.
 *
 * The column list is read once and matched in PHP, because SHOW ... LIKE does
 * not accept a bound parameter.
 */
function admin_column_type(PDO $db, $table, $column)
{
    $column = strtolower((string) $column);
    foreach ($db->query("SHOW COLUMNS FROM " . admin_sql_identifier($table))->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (strtolower((string) $row['Field']) === $column) {
            return (string) $row['Type'];
        }
    }
    return null;
}

/** Does this table already carry an index with that name? */
function admin_index_exists(PDO $db, $table, $index)
{
    $index = strtolower((string) $index);
    foreach ($db->query("SHOW INDEX FROM " . admin_sql_identifier($table))->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (strtolower((string) $row['Key_name']) === $index) {
            return true;
        }
    }
    return false;
}

/**
 * Repair the parts of `table_admin` that later work depends on.
 *
 * The shipped dump (database/native Church.sql) predates all of this: it keeps
 * the table on latin1 with a password column too short for bcrypt and no
 * uniqueness on the username. Each fix here is guarded so it runs once.
 */
function admin_repair_admin_table(PDO $db)
{
    /* 1. bcrypt hashes are 60 characters; VARCHAR(45) truncates them on
     *    insert, which silently locks everybody out. */
    $passwordType = admin_column_type($db, 'table_admin', 'password');
    if ($passwordType !== null
        && preg_match('/^(?:var)?char\((\d+)\)/i', $passwordType, $m)
        && (int) $m[1] < 255) {
        $db->exec("ALTER TABLE `table_admin` MODIFY `password` VARCHAR(255) NOT NULL");
    }

    /* 2. Two rows sharing a username make login pick an arbitrary account. */
    if (!admin_index_exists($db, 'table_admin', 'username')) {
        try {
            $db->exec("ALTER TABLE `table_admin` ADD UNIQUE KEY `username` (`username`)");
        } catch (Exception $e) {
            // Duplicates already exist. Keep the panel usable and let
            // save-admin.php block new ones until they are sorted out.
            $db->exec("ALTER TABLE `table_admin` ADD KEY `username` (`username`)");
        }
    }

    /* 3. Offboarding someone should not mean deleting their record. */
    if (admin_column_type($db, 'table_admin', 'is_active') === null) {
        $db->exec("ALTER TABLE `table_admin` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role_id`");
    }

    /* 4. A role or account change must be able to invalidate sessions that
     *    were opened before it. */
    if (admin_column_type($db, 'table_admin', 'session_version') === null) {
        $db->exec("ALTER TABLE `table_admin` ADD COLUMN `session_version` INT(10) UNSIGNED NOT NULL DEFAULT 1 AFTER `is_active`");
    }

    /* 7. Authenticator-app two-step verification. The secret is only written
     *    after the user proves a code from the new device. */
    if (admin_column_type($db, 'table_admin', 'mfa_secret') === null) {
        $db->exec("ALTER TABLE `table_admin` ADD COLUMN `mfa_secret` VARCHAR(64) NULL AFTER `password`");
    }
    if (admin_column_type($db, 'table_admin', 'mfa_enabled') === null) {
        $db->exec("ALTER TABLE `table_admin` ADD COLUMN `mfa_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mfa_secret`");
    }
    if (admin_column_type($db, 'table_admin', 'mfa_enrolled_at') === null) {
        $db->exec("ALTER TABLE `table_admin` ADD COLUMN `mfa_enrolled_at` DATETIME NULL AFTER `mfa_enabled`");
    }
    if (admin_column_type($db, 'table_admin', 'mfa_last_step') === null) {
        $db->exec("ALTER TABLE `table_admin` ADD COLUMN `mfa_last_step` BIGINT UNSIGNED NULL AFTER `mfa_enrolled_at`");
    }

    /* 5. `name` and `email` shipped as VARCHAR(45), which truncates a longer
     *    value on insert in non-strict mode. */
    foreach (['name' => 100, 'email' => 190] as $column => $length) {
        $type = admin_column_type($db, 'table_admin', $column);
        if ($type !== null
            && preg_match('/^(?:var)?char\((\d+)\)/i', $type, $m)
            && (int) $m[1] < $length) {
            $db->exec("ALTER TABLE `table_admin` MODIFY `$column` VARCHAR($length) NOT NULL");
        }
    }

    /* 6. The legacy table was latin1 while the rest of the schema is utf8mb4,
     *    so non-ASCII names were stored mis-decoded. */
    try {
        $status = $db->query("SHOW TABLE STATUS LIKE 'table_admin'")->fetch();
        if ($status && stripos((string) ($status['Collation'] ?? ''), 'utf8mb4') !== 0) {
            $db->exec("ALTER TABLE `table_admin` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    } catch (Exception $e) {
        // A shared host that forbids table rewrites must not break the panel.
    }
}

function admin_install_schema(PDO $db)
{
    static $done = false;
    if ($done) {
        return;
    }
    if (!db_runtime_schema_allowed()) {
        return;
    }

    $db->exec("CREATE TABLE IF NOT EXISTS `roles` (
        `id`          int(11)      NOT NULL AUTO_INCREMENT,
        `slug`        varchar(50)  NOT NULL,
        `name`        varchar(80)  NOT NULL,
        `description` varchar(255) NOT NULL DEFAULT '',
        `permissions` text         NOT NULL,
        `is_system`   tinyint(1)   NOT NULL DEFAULT 0,
        `created_at`  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at`  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $hasRole = $db->query("SHOW COLUMNS FROM `table_admin` LIKE 'role_id'")->fetchAll();
    if (!$hasRole) {
        $db->exec("ALTER TABLE `table_admin` ADD COLUMN `role_id` int(11) DEFAULT NULL AFTER `password`");
    }
    $hasIndex = $db->query("SHOW INDEX FROM `table_admin` WHERE Key_name = 'role_id'")->fetchAll();
    if (!$hasIndex) {
        $db->exec("ALTER TABLE `table_admin` ADD KEY `role_id` (`role_id`)");
    }

    $db->exec("CREATE TABLE IF NOT EXISTS `admin_mfa_backup_codes` (
        `id`         bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        `admin_id`   int(11)      NOT NULL,
        `code_hash`  varchar(255) NOT NULL,
        `used_at`    datetime     NULL DEFAULT NULL,
        `created_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `admin_unused` (`admin_id`, `used_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    admin_repair_admin_table($db);

    admin_audit_install_schema($db);

    /* Existing installs keep their roles; add only rights introduced later. */
    admin_apply_permission_migrations($db);

    $done = true;
}

/** Create the eight church roles when the table is empty. */
function admin_roles_seed(PDO $db, $reset = false)
{
    admin_install_schema($db);

    if ($reset) {
        $db->exec("DELETE FROM roles");
    } elseif ((int) $db->query("SELECT COUNT(*) FROM roles")->fetchColumn() > 0) {
        return;
    }

    $insert = $db->prepare(
        "INSERT INTO roles (slug, name, description, permissions, is_system)
         VALUES (:slug, :name, :description, :permissions, :system)"
    );
    foreach (admin_default_roles() as $slug => $role) {
        $insert->execute([
            ':slug' => $slug,
            ':name' => $role['name'],
            ':description' => $role['description'],
            ':permissions' => json_encode(array_values($role['permissions'])),
            ':system' => $role['system'] ? 1 : 0,
        ]);
    }
}

/* ---------------------------------------------------------------------
 *  The signed-in person
 * ------------------------------------------------------------------ */

/**
 * The signed-in admin with their role, reloaded from the database on every
 * request so a change of role or rights applies immediately.
 *
 * @return array|null
 */
function admin_current($db = null)
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    if ($db === null) {
        $db = $GLOBALS['db'] ?? null;
    }
    if (!$db instanceof PDO || empty($_SESSION['SESS_MEMBER_ID'])) {
        $cached = null;
        return null;
    }

    try {
        admin_install_schema($db);
        $stmt = $db->prepare(
            "SELECT a.id, a.name, a.email, a.username, a.file, a.role_id,
                    a.is_active, a.session_version,
                    a.mfa_secret, a.mfa_enabled, a.mfa_enrolled_at, a.mfa_last_step,
                    r.slug AS role_slug, r.name AS role_name, r.permissions AS role_permissions,
                    r.is_system AS role_is_system
             FROM table_admin a
             LEFT JOIN roles r ON r.id = a.role_id
             WHERE a.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => (int) $_SESSION['SESS_MEMBER_ID']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $e) {
        $row = null;
    }

    if ($row) {
        $expectedVersion = (int) ($_SESSION['SESS_AUTH_VERSION'] ?? 0);
        $storedVersion = (int) ($row['session_version'] ?? 0);
        if ($expectedVersion <= 0 || $storedVersion <= 0 || $expectedVersion !== $storedVersion) {
            // The account's rights or credentials changed after this session
            // was opened. The guard will sign it out and ask for a new login.
            $GLOBALS['admin_session_invalid_reason'] = 'revoked';
            $row = null;
        }
    }

    if ($row) {
        $_SESSION['SESS_ROLE_ID'] = $row['role_id'] !== null ? (int) $row['role_id'] : null;
        $_SESSION['SESS_ROLE_NAME'] = $row['role_name'] ?? '';
    }

    $cached = $row;
    return $cached;
}

/** Verify the signed-in administrator's current password before a sensitive change. */
function admin_reauth_check(PDO $db, $password)
{
    $password = (string) $password;
    $admin = admin_current($db);
    if (!$admin || empty($admin['id']) || $password === '') {
        return false;
    }

    try {
        $stmt = $db->prepare("SELECT password FROM table_admin WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => (int) $admin['id']]);
        $hash = (string) ($stmt->fetchColumn() ?: '');
        return $hash !== '' && verify_password($password, $hash);
    } catch (Exception $e) {
        return false;
    }
}

/** Invalidate every session belonging to one account. False means revocation failed. */
function admin_session_version_bump(PDO $db, $adminId)
{
    $adminId = (int) $adminId;
    if ($adminId <= 0) {
        return 0;
    }
    try {
        $stmt = $db->prepare(
            "UPDATE table_admin SET session_version = session_version + 1 WHERE id = :id"
        );
        $stmt->execute([':id' => $adminId]);
        return $stmt->rowCount();
    } catch (Exception $e) {
        return false;
    }
}

/** Invalidate every session held by people in one role. False means revocation failed. */
function admin_session_version_bump_role(PDO $db, $roleId)
{
    $roleId = (int) $roleId;
    if ($roleId <= 0) {
        return 0;
    }
    try {
        $stmt = $db->prepare(
            "UPDATE table_admin SET session_version = session_version + 1 WHERE role_id = :id"
        );
        $stmt->execute([':id' => $roleId]);
        return $stmt->rowCount();
    } catch (Exception $e) {
        return false;
    }
}

/** Rights of a role row, decoded. */
function admin_role_permissions(array $role)
{
    $raw = $role['role_permissions'] ?? ($role['permissions'] ?? '');
    $keys = json_decode((string) $raw, true);
    return is_array($keys) ? admin_valid_permissions($keys) : [];
}

/** Does the signed-in person hold this right? */
function admin_can($permission, $db = null)
{
    $admin = admin_current($db);
    if (!$admin) {
        return false;
    }
    if (($admin['role_slug'] ?? '') === 'super_admin') {
        return true;
    }
    return in_array($permission, admin_role_permissions($admin), true);
}

/** Does the signed-in person hold every one of these rights? */
function admin_can_all(array $permissions, $db = null)
{
    foreach ($permissions as $permission) {
        if (!admin_can($permission, $db)) {
            return false;
        }
    }
    return true;
}

function admin_is_super($db = null)
{
    $admin = admin_current($db);
    return $admin && ($admin['role_slug'] ?? '') === 'super_admin';
}

/* ---------------------------------------------------------------------
 *  Assigning roles without letting anyone promote themselves
 * ------------------------------------------------------------------ */

/**
 * Roles the signed-in person is allowed to hand out.
 *
 * A role may only be given if every one of its rights is already held by the
 * person doing the giving, so an administrator cannot create a super admin.
 */
function admin_assignable_roles($db = null)
{
    $db = $db instanceof PDO ? $db : ($GLOBALS['db'] ?? null);
    if (!$db instanceof PDO) {
        return [];
    }
    admin_install_schema($db);

    $roles = $db->query("SELECT * FROM roles ORDER BY is_system DESC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $mine = admin_role_permissions(admin_current($db) ?: []);
    $super = admin_is_super($db);

    $allowed = [];
    foreach ($roles as $role) {
        if ($role['slug'] === 'super_admin' && !$super) {
            continue;
        }
        if ($super || $role['slug'] === 'super_admin') {
            $allowed[] = $role;
            continue;
        }
        $rights = admin_role_permissions($role);
        if (!array_diff($rights, $mine)) {
            $allowed[] = $role;
        }
    }
    return $allowed;
}

function admin_can_assign_role($roleId, $db = null)
{
    $roleId = (int) $roleId;
    foreach (admin_assignable_roles($db) as $role) {
        if ((int) $role['id'] === $roleId) {
            return true;
        }
    }
    return false;
}

/** May the signed-in person edit or delete this account? */
function admin_can_manage_user(array $target, $db = null)
{
    if (admin_is_super($db)) {
        return true;
    }
    $mine = admin_role_permissions(admin_current($db) ?: []);
    $theirs = admin_role_permissions($target);
    return !array_diff($theirs, $mine);
}

/** How many active System Administrators exist? */
function admin_super_count($db = null)
{
    $db = $db instanceof PDO ? $db : ($GLOBALS['db'] ?? null);
    if (!$db instanceof PDO) {
        return 0;
    }
    try {
        return (int) $db->query(
            "SELECT COUNT(*) FROM table_admin a JOIN roles r ON r.id = a.role_id
             WHERE r.slug = 'super_admin' AND COALESCE(a.is_active, 1) = 1"
        )->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/** Is this account currently an active System Administrator? */
function admin_is_active_super(array $admin)
{
    return ($admin['role_slug'] ?? '') === 'super_admin'
        && (int) ($admin['is_active'] ?? 1) === 1;
}

/**
 * Would this change remove the last active System Administrator?
 *
 * Inactive super accounts deliberately do not count: they cannot sign in, so
 * they are not a way back into the panel. This covers role changes (including
 * changing your own role), deactivation and deletion.
 */
function admin_removes_last_active_super(array $current, $newRoleSlug, $newIsActive, $db = null)
{
    if (!admin_is_active_super($current)) {
        return false;
    }
    if ((string) $newRoleSlug === 'super_admin' && (int) $newIsActive === 1) {
        return false;
    }
    return admin_super_count($db) <= 1;
}

/**
 * Lock every active super row for the current transaction.
 *
 * Two administrators changing different super accounts must serialize here,
 * otherwise both could pass the pre-check and leave no active super behind.
 */
function admin_lock_active_supers(PDO $db)
{
    return $db->query(
        "SELECT a.id FROM table_admin a JOIN roles r ON r.id = a.role_id
         WHERE r.slug = 'super_admin' AND COALESCE(a.is_active, 1) = 1
         ORDER BY a.id FOR UPDATE"
    )->fetchAll(PDO::FETCH_COLUMN);
}

/* ---------------------------------------------------------------------
 *  The gate
 * ------------------------------------------------------------------ */

/** Pages that must stay open to anyone, signed in or not. */
function admin_public_pages()
{
    return ['sign-in.php', 'process_login.php', 'logout.php', 'mfa-verify.php', 'mfa-setup.php'];
}

/**
 * Refuse the current admin request unless the signed-in person holds the right
 * its page needs. Called once from includes/connect.php.
 */
function admin_guard_request(PDO $db)
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    // Only files sitting directly in /admin/ are guarded; assets and the
    // CKEditor sample folder are not part of the application.
    if (!preg_match('#/admin/[^/]+$#', $script)) {
        return;
    }

    $page = basename($script);
    if (in_array($page, admin_public_pages(), true)) {
        return;
    }

    if (empty($_SESSION['SESS_MEMBER_ID']) || empty($_SESSION['SESS_FIRST_NAME'])) {
        if (function_exists('admin_audit_log_denied_access')) {
            admin_audit_log_denied_access($db, admin_permission_for($page), 'Not signed in', [
                'id' => null,
                'name' => 'Guest',
                'username' => '',
            ]);
        }
        header('Location: sign-in.php');
        exit;
    }

    $admin = admin_current($db);
    if (!$admin) {
        // The account was deleted, or its rights/credentials changed, while
        // the session was still open.
        $reason = (string) ($GLOBALS['admin_session_invalid_reason'] ?? 'removed');
        $_SESSION = [];
        session_destroy();
        header('Location: sign-in.php?' . $reason . '=1');
        exit;
    }

    if (array_key_exists('is_active', $admin) && (int) $admin['is_active'] !== 1) {
        // The account was switched off while this session was still open.
        $_SESSION = [];
        session_destroy();
        header('Location: sign-in.php?disabled=1');
        exit;
    }

    if (empty($admin['role_id'])) {
        admin_denied_page(null, 'Your account has no role yet, so the office screens are closed to it. Ask a System Administrator to give you a role.', $db);
    }

    $permission = admin_permission_for($page);
    if ($permission === null) {
        admin_denied_page(null, 'This screen is not part of your admin menu.', $db);
    }

    if (function_exists('billing_module_pages')
        && function_exists('billing_module_retired')
        && in_array($page, billing_module_pages(), true)
        && billing_module_retired($db)) {
        admin_denied_page(null, 'The client billing module has been retired for this office.', $db);
    }

    if (!admin_can($permission, $db)) {
        admin_denied_page($permission, '', $db);
    }
}

/** A clear, quiet "not your desk" page. Rendered without the admin chrome. */
function admin_denied_page($permission = null, $message = '', $db = null)
{
    if (!$db instanceof PDO) {
        $db = $GLOBALS['db'] ?? null;
    }
    if ($db instanceof PDO && function_exists('admin_audit_log_denied_access')) {
        admin_audit_log_denied_access($db, $permission, $message);
    }
    http_response_code(403);
    $role = (string) ($_SESSION['SESS_ROLE_NAME'] ?? 'No role');
    $name = (string) ($_SESSION['SESS_FIRST_NAME'] ?? '');
    $needed = $permission !== null ? admin_permission_label($permission) : '';
    if ($message === '') {
        $message = 'This part of the office is not open to your role.';
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Not available | Church Admin</title>
<link href="css/admin-ui.css" rel="stylesheet" type="text/css">
<style>
  body { background: #f4f6f8; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; margin: 0; }
  .deny-wrap { max-width: 560px; margin: 9vh auto; padding: 0 20px; }
  .deny-card { background: #fff; border: 1px solid #e6e9ee; border-radius: 14px; padding: 30px; box-shadow: 0 10px 30px rgba(16,24,40,.06); }
  .deny-icon { width: 46px; height: 46px; border-radius: 12px; background: #fff4ed; color: #d97706; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 16px; }
  h1 { font-size: 21px; margin: 0 0 8px; color: #101828; }
  p { color: #475467; font-size: 14px; line-height: 1.65; margin: 0 0 12px; }
  .deny-meta { background: #f9fafb; border: 1px solid #eef1f5; border-radius: 10px; padding: 12px 14px; font-size: 13px; color: #475467; margin: 18px 0 22px; }
  .deny-meta strong { color: #101828; }
  .deny-actions { display: flex; gap: 10px; flex-wrap: wrap; }
  .deny-btn { display: inline-block; padding: 10px 16px; border-radius: 9px; text-decoration: none; font-size: 13.5px; font-weight: 600; }
  .deny-btn-primary { background: #0E7C7B; color: #fff; }
  .deny-btn-light { background: #f2f4f7; color: #344054; }
</style>
</head>
<body>
  <div class="deny-wrap">
    <div class="deny-card">
      <div class="deny-icon"><i class="lnr lnr-lock"></i>&#128274;</div>
      <h1>Not your desk</h1>
      <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
      <?php if ($needed !== ''): ?>
        <p>This screen needs the right <strong><?= htmlspecialchars($needed, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
      <?php endif; ?>
      <div class="deny-meta">
        Signed in as <strong><?= htmlspecialchars($name !== '' ? $name : 'unknown', ENT_QUOTES, 'UTF-8') ?></strong><br>
        Role: <strong><?= htmlspecialchars($role !== '' ? $role : 'none', ENT_QUOTES, 'UTF-8') ?></strong>
      </div>
      <div class="deny-actions">
        <a class="deny-btn deny-btn-primary" href="index.php">Back to the dashboard</a>
        <a class="deny-btn deny-btn-light" href="logout.php">Sign out</a>
      </div>
    </div>
  </div>
</body>
</html>
    <?php
    exit;
}

/* ---------------------------------------------------------------------
 *  Sidebar
 * ------------------------------------------------------------------ */

/**
 * Drop every sidebar link the signed-in person cannot open.
 *
 * Works on the shape admin/header.php builds:
 *   [label, icon, 'file.php'] or [label, icon, [[label, file, [extras]], ...]]
 */
function admin_nav_filter(array $nav)
{
    $out = [];
    foreach ($nav as $section => $entries) {
        $kept = [];
        foreach ($entries as $entry) {
            if (!is_array($entry[2])) {
                if (admin_can(admin_permission_for($entry[2]))) {
                    $kept[] = $entry;
                }
                continue;
            }

            $links = [];
            foreach ($entry[2] as $link) {
                if (admin_can(admin_permission_for($link[1]))) {
                    $links[] = $link;
                }
            }
            if ($links) {
                $entry[2] = $links;
                $kept[] = $entry;
            }
        }
        if ($kept) {
            $out[$section] = $kept;
        }
    }
    return $out;
}

/** Short label of the signed-in person's role, for the top bar. */
function admin_role_label($db = null)
{
    $admin = admin_current($db);
    if (!$admin) {
        return 'No role';
    }
    return $admin['role_name'] ?: 'No role assigned';
}
