# Church Website — Modernization to International Standards
# Migration Roadmap: Native PHP → Laravel / WordPress

You chose: **migrate to Laravel/WordPress**, keep the modern international look,
and start with **Sermons + Live, Ministries + Groups, Prayer + Testimonies**.
This pass builds all three **inside the current native codebase** in a
migration-ready shape, so nothing breaks and the move later is mostly copy-paste.

## What was built in this pass (native, working on XAMPP/cPanel)

Public (international-standard functions):
- `sermons.php` + `sermon-detail.php` — series filter, YouTube auto-embed,
  audio/video links, share buttons, latest-message feature block.
- `ministries.php` + `ministry-detail.php` — ministries vs small groups,
  leader/meeting/venue, WhatsApp link, join form → `save-ministry-join.php`.
- `prayer.php` — prayer request form (private by default) → `save-prayer.php`;
  testimony submit → `save-testimony.php` (moderated wall).
- `watch-live.php` — YouTube/live-embed player driven by Settings;
  falls back gracefully when no link is set.
- Homepage (`index.php`) — Watch-Live band + Latest Message / Ministries /
  Prayer / Giving cards. Footer + sticky mobile CTA (Watch / Visit / Give).

Admin:
- Sermons: `add-sermon.php`, `save-sermon.php`, `manage-sermons.php`,
  `edit-sermon.php`, `update-sermon.php`, `delete-sermon.php`.
- Ministries: `add-ministry.php`, `save-ministry.php`, `manage-ministries.php`,
  `edit-ministry.php`, `update-ministry.php`, `delete-ministry.php`,
  `ministry-joins.php` (inbox).
- Care: `manage-prayers.php` + `update-prayer.php` + `delete-prayer.php`;
  `manage-testimonies.php` + approve/hide/delete.
- Settings: new **Live Stream & Media** section (YouTube channel, live URL,
  raw embed) — `settings.php` + `save-setting.php` updated.
- Nav (`admin/header.php`) + Dashboard quick actions updated.

Shared/data layer:
- `church-functions.php` — `church_ensure_schema()` (CREATE TABLE IF NOT EXISTS
  for all 5 tables + settings columns), `church_youtube_id()`,
  `church_get_settings()`, `church_is_live()`. Included by every new page, so
  XAMPP works with **zero manual DB import**.
- `database/migrate-v2-church-functions.sql` — the same schema + seed
  ministries/sermons as a re-runnable SQL file (use for Laravel seeders or
  WordPress import).
- `css/international.css` — additive modern layer (cards, pills, live badge,
  responsive video, mobile sticky CTA). Loaded in `header.php`.

Security kept: CSRF on all forms, PDO prepared statements, `e()` escaping,
email validation, YouTube-ID extraction (no raw-URL embed XSS), admin session
gate on every admin handler.

## Recommended migration path

### Option A — WordPress (fastest for a church, ~1–2 weeks)
Best if non-developers will update sermons/events weekly.
1. Install WP + theme (Astra/GeneratePress + Church plugins).
2. Map tables → post types:
   - `sermons` → CPT `sermon` (Pods/CPT UI) + Sermon Manager plugin;
     import via WP All Import from CSV exported from `sermons`.
   - `ministries` → CPT `ministry`; `testimonies` → CPT `testimony`;
   - `prayer_requests` + `ministry_joins` → FluentForms/Gravity entries
     (private), or Keep private in inbox only.
   - `news` → posts; `events` → The Events Calendar; `gallery` → Envira/Modula;
     `pledges` → GiveWP + M-Pesa add-on (replaces manual `pledges` flow).
3. Recreate `watch-live.php` as a WP page with YouTube embed block.
4. Redirect old `.php` URLs → new permalinks (Redirection plugin).
5. Keep this native copy as the data source until cutover; export with
   `mysqldump hillsoft_real sermons ministries ministry_joins prayer_requests testimonies`.

### Option B — Laravel (best long-term app, ~3–6 weeks)
Best if you want member portal, M-Pesa Daraja STK push, APIs, roles.
1. `laravel new church-app`; auth (Breeze), admin (Filament — gives you the
   current admin UI in days, not weeks).
2. Models/migrations mirror `migrate-v2-church-functions.sql` 1:1:
   `Sermon, Ministry, MinistryJoin, PrayerRequest, Testimony` + existing
   `News, Event, Gallery, Pledge, Setting`.
3. Filament resources = instant replacement for all `admin/*.php` pages;
   public site = Blade + Tailwind (reuse `international.css` class names).
4. M-Pesa: Daraja API (STK push + callback → `pledges` status `fulfilled`);
   keep current manual-code field as fallback.
5. Import: `mysqldump` → Laravel seeders; keep `church_youtube_id()` logic as
   `App\Support\YouTube::id()`.
6. Deploy on Forge/VPS; keep cPanel native site read-only during cutover.

## Suggested next steps (in order)
1. Visit in browser: `/sermons.php`, `/ministries.php`, `/prayer.php`,
   `/watch-live.php`, admin → Sermons/Ministries/Prayer/Testimonies/Settings.
2. In admin Settings, paste your YouTube channel + live URL.
3. Add 2–3 real sermons + approve 1 testimony to see the homepage populate.
4. Decide A vs B; this code is structured so either import is mechanical.
5. Later phases (not yet built): membership/baptism/volunteer CRM, event RSVP +
   calendar sync, M-Pesa Daraja STK, newsletter, multilingual, podcast RSS.

## Rollback
All changes are additive except small edits to `header.php`, `footer.php`,
`index.php`, `admin/header.php`, `admin/index.php`, `admin/settings.php`,
`admin/save-setting.php`. New files are standalone — delete them to revert
to the old IA without touching news/events/gallery/giving.
