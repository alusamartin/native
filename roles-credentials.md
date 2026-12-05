# Grace Fellowship Church Kenya — Roles, Credentials & Permission Structure

**Verified:** 26 November 2026, by logging in as every demo account — all eight roles now have one — over real HTTP against the running site (`http://localhost/native/admin/sign-in.php`).
Everything below was read from the live database (`roles`, `table_admin`) and from `includes/admin-auth.php`, then confirmed against what each role actually sees on screen.

---

## 1. The eight roles

| # | Slug | Name | System role | Rights held | Purpose |
|---|------|------|-------------|-------------|---------|
| 1 | `super_admin` | System Administrator | **Yes — locked** | 30 of 30 | Full access. Only role that can create roles and change rights. Cannot be edited or deleted. |
| 2 | `senior_pastor` | Senior Pastor | No | 11 | Oversight of preaching, care and the public site. Sees giving figures but never enters money. |
| 3 | `church_administrator` | Church Administrator | No | 21 | Runs the office: website, events, people, settings, admin users, pledge follow-up. |
| 4 | `finance_officer` | Finance Officer / Treasurer | No | 9 | Owns the books: offerings, imports, ledger, corrections, exports, pledges, monthly report. |
| 5 | `ushering` | Ushering & Counting | No | 2 | Counts Sunday cash, declares M-Pesa and till totals. Cannot open the ledger. |
| 6 | `media_team` | Media & Communications | No | 7 | Sermons, news, events, photos, website copy. No giving, no settings, no users. |
| 7 | `ministry_leader` | Ministry Leader | No | 6 | One ministry: its page, its join requests, RSVPs for its events. |
| 8 | `church_secretary` | Church Secretary | No | 8 | Front desk: messages, next steps, prayer, newsletter, pledge follow-up, RSVPs. |

> **Not a strict hierarchy.** Only `super_admin` outranks everything. `church_administrator` does **not** hold `roles.manage`, and `finance_officer` holds giving rights that nobody else has — so “higher” and “lower” only make sense per right, not per role.

---

## 2. Demo accounts (credentials)

All eight accounts use the same demo password. Every role has a login, so the menus in section 4 were watched on screen rather than inferred from the database.

| Name in system | Username | Password | Role | Slug |
|---|---|---|---|---|
| Church Office | `admin` | `Grace@2026` | System Administrator | `super_admin` |
| Grace Wanjiku | `office` | `Grace@2026` | Church Administrator | `church_administrator` |
| CPA Mercy Chebet | `finance` | `Grace@2026` | Finance Officer / Treasurer | `finance_officer` |
| Rev. Peter Mwangi | `pastor` | `Grace@2026` | Senior Pastor | `senior_pastor` |
| Esther Njeri | `secretary` | `Grace@2026` | Church Secretary | `church_secretary` |
| Daniel Kiptoo | `ministry` | `Grace@2026` | Ministry Leader | `ministry_leader` |
| Faith Achieng | `media` | `Grace@2026` | Media & Communications | `media_team` |
| Brian Mutua | `usher` | `Grace@2026` | Ushering & Counting | `ushering` |

*Sign in at `http://localhost/native/admin/sign-in.php`. The form is CSRF-protected, so log in through the page itself (or carry the token) rather than POSTing credentials bare.*

`php database/seed-demo.php` recreates all eight accounts and resets their passwords, so a demo can be restarted at any time.

---

## 3. Full rights matrix

30 rights × 8 roles, taken from `roles.permissions` in the database. `Yes` = the role holds the right; `—` = it does not, and every page or handler needing it returns **403 “Not your desk”**.

| Right | Key | System Administrator | Senior Pastor | Church Administrator | Finance Officer / Treasurer | Ushering & Counting | Media & Communications | Ministry Leader | Church Secretary |
|---|---|---|---|---|---|---|---|---|---|
| **Overview** | | | | | | | | | |
| Open the dashboard and help pages | `dashboard.view` | Yes | Yes | Yes | Yes | Yes | Yes | Yes | Yes |
| Upload and reuse images in the media library | `media.manage` | Yes | Yes | Yes | — | — | Yes | Yes | Yes |
| **Website content** | | | | | | | | | |
| Edit page copy, welcome note, about and programmes | `content.manage` | Yes | — | Yes | — | — | Yes | — | — |
| Church details, paybill, till and site theme | `settings.manage` | Yes | — | Yes | — | — | — | — | — |
| Write, edit and publish news | `news.manage` | Yes | — | Yes | — | — | Yes | — | — |
| Create and edit events | `events.manage` | Yes | Yes | Yes | — | — | Yes | Yes | — |
| See and remove event RSVPs | `rsvp.manage` | Yes | Yes | Yes | — | — | — | Yes | Yes |
| Photo gallery | `gallery.manage` | Yes | — | Yes | — | — | Yes | — | — |
| Sermons, including drafts | `sermons.manage` | Yes | Yes | Yes | — | — | Yes | — | — |
| Leadership team | `exco.manage` | Yes | — | Yes | — | — | — | — | — |
| Ministries and home groups | `ministries.manage` | Yes | — | Yes | — | — | — | Yes | — |
| Ministry join requests | `joins.manage` | Yes | — | Yes | — | — | — | Yes | — |
| **Church life** | | | | | | | | | |
| Contact and visit messages | `messages.manage` | Yes | Yes | Yes | — | — | — | — | Yes |
| Prayer requests | `prayer.manage` | Yes | Yes | Yes | — | — | — | — | Yes |
| Testimonies, including approval | `testimonies.manage` | Yes | Yes | Yes | — | — | — | — | — |
| Next-step requests (membership, baptism, counselling) | `connect.manage` | Yes | Yes | Yes | — | — | — | — | Yes |
| Send SMS broadcasts and use the outreach dashboard | `messaging.manage` | Yes | Yes | Yes | — | — | — | — | Yes |
| Newsletter list and export | `subscribers.manage` | Yes | — | Yes | — | — | — | — | Yes |
| **Giving** | | | | | | | | | |
| Count a Sunday service offering | `giving.offering` | Yes | — | — | Yes | Yes | — | — | — |
| Record a contribution by hand | `giving.record` | Yes | — | — | Yes | — | — | — | — |
| Upload or paste a statement | `giving.import` | Yes | — | — | Yes | — | — | — | — |
| Open the giving ledger and its audit trail | `giving.ledger` | Yes | Yes | Yes | Yes | — | — | — | — |
| Correct, exclude or delete ledger lines | `giving.edit` | Yes | — | — | Yes | — | — | — | — |
| Export the ledger as CSV | `giving.export` | Yes | — | — | Yes | — | — | — | — |
| Open and print the monthly giving report | `giving.report` | Yes | Yes | Yes | Yes | — | — | — | — |
| Pledges and confirmations | `pledges.manage` | Yes | — | Yes | Yes | — | — | — | Yes |
| **Administration** | | | | | | | | | |
| Add and edit admin users | `users.manage` | Yes | — | Yes | — | — | — | — | — |
| Create roles and change what each role may do | `roles.manage` | Yes | — | — | — | — | — | — | — |
| Open the accountability log | `audit.view` | Yes | — | — | — | — | — | — | — |
| Export the accountability log as CSV | `audit.export` | Yes | — | — | — | — | — | — | — |

### Quick “who can do what” summary

- **Money in:** only `finance_officer` (record, import, edit, export) and `ushering` (offering count). `super_admin` can do everything.
- **Money out (reading):** `finance_officer`, `church_administrator`, `senior_pastor` see the ledger and monthly report; `ushering` sees neither.
- **Website:** `media_team` owns copy, news, events, photos, sermons — but not site settings, leadership or ministries. `church_administrator` owns all of it. `senior_pastor` owns events and sermons only.
- **People & care:** `senior_pastor`, `church_administrator`, `church_secretary` cover messages, prayer and next steps; only the first two handle testimonies.
- **Roles:** `super_admin` alone. Audit viewing and export are separate rights (`audit.view`, `audit.export`) so an auditor role can do that work without `roles.manage`.

---

## 4. What each role actually sees in the sidebar

Captured from the rendered admin menu after signing in. Sections with no permitted link disappear entirely; groups whose links are all forbidden disappear from the list. The link counts are the sidebar's own links, **excluding the Log out item** and the top-bar menu.

### `admin` — System Administrator (36 links)
- **Overview** — Dashboard · Media library · Help & guide
- **Website content** — Page content (Home page & footer, Welcome note, About us, Our programmes, Site settings) · News (Write, All) · Events (New, All, RSVPs) · Photo gallery (Add, All) · Sermons (Add, All) · Leadership (Add, All) · Ministries (Add, All, Join requests)
- **Church life** — Care & prayer (Contact messages, Prayer requests, Testimonies, Connect requests, Newsletter list) · Giving (Service offering, Pledges & contributions, Record contribution, Import statement, Giving ledger, Monthly report)
- **Administration** — Admin accounts (Add admin, Admin list, Roles & rights)

### `finance` — Finance Officer / Treasurer (8 links)
- **Overview** — Dashboard · Help & guide *(no Media library)*
- **Church life** — Giving (Service offering, Pledges & contributions, Record contribution, Import statement, Giving ledger, Monthly report)

### `pastor` — Senior Pastor (14 links)
- **Overview** — Dashboard · Media library · Help & guide
- **Website content** — Events (New, All, RSVPs) · Sermons (Add, All)
- **Church life** — Care & prayer (Contact messages, Prayer requests, Testimonies, Connect requests — *no Newsletter list*) · Giving (Giving ledger, Monthly report — *no offering, no record, no import*)

### `usher` — Ushering & Counting (3 links)
- **Overview** — Dashboard · Help & guide
- **Church life** — Giving (Service offering **only**)

### `media` — Media & Communications (15 links)
- **Overview** — Dashboard · Media library · Help & guide
- **Website content** — Page content (Home page & footer, Welcome note, About us, Our programmes — *no Site settings*) · News (Write, All) · Events (New, All — *no RSVPs*) · Photo gallery (Add, All) · Sermons (Add, All)

### `office` — Church Administrator (32 links)
- **Overview** — Dashboard · Media library · Help & guide
- **Website content** — Page content (Home page & footer, Welcome note, About us, Our programmes, Site settings) · News (Write, All) · Events (New, All, RSVPs) · Photo gallery (Add, All) · Sermons (Add, All) · Leadership (Add, All) · Ministries (Add, All, Join requests)
- **Church life** — Care & prayer (Contact messages, Prayer requests, Testimonies, Connect requests, Newsletter list) · Giving (Pledges & contributions, Giving ledger, Monthly report — *no offering, no record, no import*)
- **Administration** — Admin accounts (Add admin, Admin list — *no Roles & rights*)

### `ministry` — Ministry Leader (9 links)
- **Overview** — Dashboard · Media library · Help & guide
- **Website content** — Events (New, All, RSVPs) · Ministries (Add, All, Join requests)

### `secretary` — Church Secretary (9 links)
- **Overview** — Dashboard · Media library · Help & guide
- **Website content** — Events (RSVPs **only** — no New, no All)
- **Church life** — Care & prayer (Contact messages, Prayer requests, Connect requests, Newsletter list — *no Testimonies*) · Pledges & contributions

---

## 5. How it is structured

### Database

| Table | Columns | Notes |
|---|---|---|
| `roles` | `id`, `slug`, `name`, `description`, `permissions` (JSON array of right keys), `is_system`, `created_at`, `updated_at` | `is_system = 1` marks the locked System Administrator role. |
| `table_admin` | `id`, `name`, `email`, `username`, `password` (hashed), `file`, `role_id` | `role_id` → `roles.id`. Each person has exactly one role. |

Schema lives in `database/roles-schema.sql` and is created/upgraded by `admin_install_schema()` in `includes/admin-auth.php`.

### Code

| Piece | File | Role in the system |
|---|---|---|
| Right catalogue | `includes/admin-auth.php` → `admin_permission_groups()` / `admin_permissions()` | The 30 rights, grouped in the order the office meets them. |
| Route map | `includes/admin-auth.php` → `admin_route_permissions()` | **109 entries**: admin page/handler file name → the single right it needs. Unlisted files are refused. `mfa-setup.php` and `mfa-verify.php` are the only public admin pages, reachable only with a pending sign-in challenge. |
| Lookup | `admin_permission_for($file)` | Strips path, query string and fragment, then returns the right or `null`. |
| Gate | `includes/connect.php` → `admin_guard_request($db)` | Runs on **every** request whose script sits in `/admin/`. Covers pages and POST handlers alike, so a new page fails closed. |
| Capability check | `admin_can($key)` | `super_admin` short-circuits to `true`; otherwise checks the role's JSON list. |
| User-management check | `admin_can_manage_user($db, $row)` | Blocks acting on an account that holds rights the actor does not. |
| Menu filter | `admin_nav_filter($asNav)` (used by `admin/header.php`) | Drops sections and groups whose links are all forbidden. |
| Role label | `admin_role_label($db)` | Shows the signed-in person's role in the top bar and on the 403 page. |
| Role screens | `admin/roles.php`, `admin/save-role.php`, `admin/delete-role.php` | List/create/edit/delete roles; edit the rights checkboxes. |
| User screens | `admin/adminlist.php`, `admin/add-admin.php`, `admin/edit-admin.php` | Assign a role when creating or editing an account. |

### Safety rules built in

1. **Fail closed** — an admin file with no route entry is refused, not opened.
2. **No privilege escalation** — `save-role.php` and `delete-role.php` reject any submission that touches a right the signer does not hold themselves (`array_diff($rights, $mine)`).
3. **Locked system role** — `super_admin` rights cannot be edited and the role cannot be deleted.
4. **Last active administrator protected** — `admin_super_count()` counts only active `super_admin` accounts; inactive supers cannot sign in, so they do not satisfy the guard. Demotion, deactivation and deletion are blocked when they would remove the final active one.
5. **Role in use protected** — a role with people assigned cannot be deleted.
6. **Consistent UI** — the top-bar menu items (Edit website, Roles & rights, Settings) are each gated on their own right, so no menu entry leads to a 403.
7. **Two-step verification** — `super_admin` sign-in requires an authenticator code (first sign-in enrolls one). Role and administrator-account changes require the current password plus a fresh code, and fail closed for an account with no authenticator. Five wrong codes within 15 minutes lock code checks for 15 minutes.

---

## 6. Verification log — 26 November 2026

| Check | Result |
|---|---|
| `admin` login → full menu (36 links, all four sections, Roles & rights, Settings) | Pass |
| `finance` login → Overview + Giving only; the ledger loads with its audit trail and the CSV export | Pass |
| `finance` → `media.php` | **403 “Not your desk”** (“needs the right Upload and reuse images in the media library”) |
| `pastor` login → Events, Sermons, Care & prayer (4 of 5), Giving (ledger + report only) | Pass |
| `pastor` → `import-statements.php` | **403** (“needs the right Upload or paste a statement”) |
| `usher` login → Dashboard, Help & guide, Service offering only | Pass |
| `usher` → `giving-transactions.php` | **403** |
| `media` login → Media library, Page content (no Site settings), News, Events (no RSVPs), Gallery, Sermons | Pass |
| `media` → `manage-event-rsvps.php` | **403** |
| `office` login → everything except Roles & rights and money entry (32 links) | Pass |
| `office` → `roles.php` | **403** (“needs the right Create roles and change what each role may do”) |
| `office` → `manage-prayers.php` | 200 — the administrator really does hold `prayer.manage` |
| `ministry` login → Media library, Events with RSVPs, Ministries + Join requests (9 links) | Pass |
| `ministry` → `giving-transactions.php` | **403** (“Open the giving ledger and its audit trail”) |
| `secretary` login → Media library, RSVPs only, Care & prayer minus Testimonies, Pledges (9 links) | Pass |
| `secretary` → `manage-testimonies.php` | **403** (“Testimonies, including approval”) |
| Route-map audit | 106 routes · 30 rights · every right used at least once · no map entry without a file · only `header.php`, `footer.php`, `logout.php`, `process_login.php`, `sign-in.php` unmapped (includes/login, never requested directly) |
| Top-bar **Settings** link for roles without `settings.manage` | **Fixed during this check** — the link was unconditional and led to a 403 for every role except System Administrator and Church Administrator. It is now wrapped in `admin_can('settings.manage')` in `admin/header.php`. |

---

## 7. Known limitations

| Limitation | Effect |
|---|---|
| **No per-ministry scoping** — `ministry_leader` sees every ministry, not just their own. | Would need a `ministry_id` on `table_admin` plus filters on the ministry screens. |
| **One role per person** — no temporary or combined roles. | A treasurer who also handles the newsletter needs a custom role. |
| **No self-service password reset** — an administrator sets passwords. | Acceptable for a small office; add email reset before go-live if staff turnover is high. |
| **PDF statements are not read** — import accepts CSV/TSV/TXT and pasted text only. | Finance must export CSV from the bank or M-Pesa portal. |
| **Shared demo password** (`Grace@2026`) on all eight accounts. | Change every password before the system holds real money data. |
| **`roles.manage` is held only by `super_admin`.** | The Church Administrator can add people but cannot invent roles; that is deliberate, but means role changes need the System Administrator. |
