# Multi-Site Theming & Deployment Plan

> **Status:** DRAFT — not started. Nothing in this document has been implemented.
> **Saved:** 2026-11-26
> **Goal:** Five churches, one backend, one site structure, five distinct visual themes.

---

## Context

The existing codebase already has the bones for this:

- `themes/classic/`
- `colors/`
- `style-switcher/`
- `settings.manage` is already described as *"Church details, paybill, till and **site theme**"*

This is an audit-and-formalise job, not a from-scratch build.

**Known hardcoded identity to fix (found already):**

- `admin/footer.php` → `https://gracefellowship.co.ke`
- `admin/header.php` → `"Grace Fellowship Church Kenya"` in `<title>`

These are the real reason site #2 would look identical to site #1.

---

## Decision 1 — the fork that shapes everything

> **PENDING.** Recommended: **A**. Must be settled before Phase 1.

| | **A. One codebase, five installs** | **B. One install, five tenants** |
|---|---|---|
| Code | Shared, versioned, updated once | Shared, one copy |
| Database | 5 separate DBs, identical schema | 1 DB, `church_id` on every table |
| Admin panel | 5 logins, each sees only its church | 1 login, "switch church" selector |
| Theme resolution | Per-install config | Per-row at runtime |
| Isolation | Hard — impossible to leak | Soft — one missing `WHERE church_id` leaks a giving ledger |
| Effort for *this* codebase | ~25–35 days | ~70–110 days |

**Why A:** the schema has zero tenant awareness and there are 40+ `table_*` files
full of queries. Adding `church_id` everywhere means touching every query, and the
failure mode — Church B seeing Church A's M-Pesa ledger — is a legal problem, not a
testing problem. Separate DBs give hard isolation, per-church backups, and no new
attack surface.

B only wins if hosting cost demands it. At five churches it does not.

---

## The theming principle

**The theme decides how it *looks*. It never decides what the site *is*.**

| Never changes (shared) | Changes per church (themed) |
|---|---|
| Page set and routing | Colours, fonts, radii, spacing |
| DB schema | Hero/imagery, logo placement |
| Admin panel | Component styling (buttons, cards, nav) |
| Giving module & ledger | Default background textures |
| Roles, permissions, security | Print styles for the report |
| All business logic | Any of the above, scoped by `body.theme-<id>` |

A theme that needs different *markup* is a bug in the shared template, not a reason
to fork. Hold that line and themes cost 2–4 days each instead of 2–3 weeks.

---

## Target structure

```
shared/                          ← one versioned codebase, updated once
  includes/  admin/  css/  js/  plugins/  database/
  config.php.dist                ← template, no secrets
  themes/
    classic/                     ← default / fallback, already exists
    theme-02/ … theme-05/
      manifest.json              ← id, name, version, author, screenshot
      screenshot.png
      tokens.css                 ← THE design decisions (colors, fonts, radii)
      overrides.css              ← component-level tweaks only
      overrides/                 ← optional, whitelisted partials only
      functions.php              ← optional, filters only — no queries, no logic

sites/
  gracefellowship/
    config.php                   ← DB creds, SITE_NAME, THEME_ID, allowlist
    uploads/                     ← per-site, never shared
    logs/
  church-02/ … church-05/
```

**Non-negotiables:** `config.php` is per-site and outside the shared tree;
`uploads/` is per-site. Shared code with shared uploads means Church A's photos in
Church B's media library.

---

## Step-by-step plan

### Phase 0 — Audit what already exists *(1–2 days)*

1. Read `themes/classic/`, `colors/`, `style-switcher/` in full. Is `style-switcher`
   a live customer-facing control or a dev preview tool? If live, you may already
   have partial per-session theming.
2. Grep the tree for hardcoded assets: `<link href=`, `<script src=`,
   `background:url(`, inline `style=`.
3. Grep for hardcoded identity — start with the two listed above; find every one.
4. Grep `css/` for literal hex colours, `font-family` stacks, `border-radius`
   values. That count is your token list.
5. Write the boundary doc: shared vs themed, as a table.

**Deliverable:** asset inventory, hardcoded-identity list, boundary doc.

### Phase 1 — Extract configuration *(1 day)*

6. Move DB credentials out of the top of `includes/connect.php` into `config.php`,
   loaded via `config.php.dist`.
7. Add `SITE_ID`, `SITE_NAME`, `SITE_URL`, `THEME_ID`, `THEME_ALLOWLIST`.
8. Replace every hardcoded church name/URL from step 3 with config/settings lookup.
9. Keep `connect.php` behaviour otherwise byte-identical.

**Gate:** the security suite from the 2026-11-26 hardening session still passes —
sign-in, guard, role checks, public pages. This is the only change that makes N
installs possible, and it must not break that work.

### Phase 2 — Theme loader *(2–3 days)*

10. `theme_path($rel)`, `theme_url($rel)` — resolve against `THEME_ID`, **fall back
    to `themes/classic/` on any miss, never 404.**
11. `theme_config()` reads `manifest.json`.
12. Emit `<body class="theme-<?= e($themeId) ?>">` so themes can scope their CSS.
13. Route the existing CSS/JS queues through the loader.
14. Enforce the allowlist: a `THEME_ID` outside `THEME_ALLOWLIST` falls back to
    classic. Prevents a typo blanking a site, and stops a church switching to a
    half-finished theme.

**Gate:** site renders identically with the loader on and `THEME_ID=classic`.

### Phase 3 — Tokenise the design *(3–5 days — highest-leverage work)*

15. Create `css/tokens.css` with `:root { --brand: …; --font-body: …;
    --radius: …; --space-…: … }`.
16. Rewrite shared CSS to consume `var(--…)` instead of literals.
17. `themes/classic/tokens.css` supplies the current values — the site looks
    **pixel-identical** when you finish.

**Regression gate for the whole programme.** If appearance changes here, a token
was missed.

Why this matters more than any other step: once design is tokens, a theme is *a file
of variable assignments plus a screenshot*. Themes 02–05 stop being builds and
become 2–4 days each. Skip this and you maintain five full stylesheets that drift
apart forever.

### Phase 4 — Build the five themes *(2–4 days each, 8–20 days total)*

18. Scaffold `themes/theme-NN/` from a template.
19. Set tokens: palette, two fonts, radii, spacing scale.
20. `overrides.css` for component-level differences only (nav treatment, hero
    style, card shape).
21. Church-specific imagery and fonts.
22. If markup genuinely must differ: fragment goes in `overrides/` on a
    **whitelisted** list (e.g. `hero`, `footer-cta`). Anything outside the
    whitelist is unavailable to a theme. Without this, themes quietly become forks.
23. `screenshot.png` for the admin picker.
24. Run the Phase 7 matrix before marking done.

**Order:** build theme 02 *immediately* after Phase 3, while the token system is
fresh. It proves the architecture. Then 03–05 are mechanical.

### Phase 5 — Deployment topology *(2–3 days)*

25. Pick a mechanism for N installs from shared code:
    - **Windows junctions** (XAMPP) — one codebase, five docroots
    - **Five copies + deploy script** syncing shared code, excluding
      `config.php`/`uploads/`/`logs/` — crude but bulletproof
    - **Five vhosts** on shared code with per-site `config.php`
26. One command pushes an update to all five. Write it before you need it.
27. Per-site backup: DB dump + `uploads/`, automated, tested by restoring one.

### Phase 6 — Seed five churches *(2–3 days)*

28. Parameterise `database/seed-demo.php` — it hardcodes `DEMO_PASSWORD` and the
    demo accounts. Make site name, branding, paybill/till, contact, socials and
    theme id inputs.
29. Load each church's real content: logo, hero, sermons, events, leaders,
    ministries.
30. Set `THEME_ID` per site.
31. **Leakage check — most important test in this phase:** from each site, confirm
    you cannot reach another site's uploads, DB, admin or absolute URLs. Change the
    site id in the browser and confirm nothing follows you.

### Phase 7 — QA matrix *(2–3 days)*

32. Theme × page × role. 5 themes × ~20 pages × 8 roles is the real surface —
    sample sensibly rather than brute-forcing all 800.
33. **Print/PDF legibility of the giving report per theme** — always forgotten, and
    the treasurer is the one who notices.
34. Mobile breakpoints per theme (tokens change layout, not just colour).
35. Contrast/accessibility per theme — a pale palette passing on desktop can fail on
    the mobile hero.
36. Re-run the security suite on **every** site, not just the first.

### Phase 8 — Rollout & maintenance *(ongoing)*

37. Version tag the shared codebase. Record which commit each site runs.
38. Theme versioning in `manifest.json` — a theme fix ships as a theme update, not a
    codebase update.
39. New-church onboarding checklist, target **half a day**: new DB → seed → config →
    uploads → theme → QA pass.
40. Write the "adding theme 06" doc while you still remember why each rule exists.

---

## Rules that protect you

1. **Never fork per church.** Copy-paste once and by month three you have five
   codebases and fix every bug five times. One codebase, N configs, always.
2. **Themes get tokens and whitelisted overrides — not PHP.** A theme
   `functions.php` that runs queries or business logic is a fork wearing a costume.
3. **Config and uploads live outside the shared tree.** Non-negotiable.
4. **Hardcoded identity is the real cause of "all five look the same".** Colours are
   the easy part; the church's name, URL, logo and paybill in the footer are what
   actually make them identical.
5. **Fallback must be total.** Missing token, missing file, bad theme id →
   `classic`. A theme should never be able to blank a site.
6. **Test cross-site leakage before every launch.** Separate DBs make it
   near-impossible, but absolute URLs and shared `uploads/` are the two places it
   still sneaks through.

---

## Sequencing

```
Phase 0 ──► 1 ──► 2 ──► 3 ──┬──► 4 (theme 02)   ← prove it works
                            ├──► 4 (themes 03–05) ← now mechanical
Phase 5 ────────────────────┴──► 6 ──► 7 ──► 8
```

Phases 0–3 are done **once** and are the foundation. Phases 5–8 can start in
parallel with Phase 4 once Phase 3 has passed its gate.

**Rough planning numbers** (revise after Phase 0):

| Block | Days |
|---|---|
| Foundation (Phases 0–3) | 7–11 |
| Five themes (Phase 4) | 8–20 |
| Deployment + content + QA (Phases 5–7) | 8–12 |

First church live after Phases 0–3 plus one theme; the other four follow quickly.

---

## Open questions — resolve before Phase 1

- [ ] **Decision 1 — A or B?** (Plan argues A. If hosting forces B, rewrite this plan.)
- [ ] **Do churches pick their own theme?** If yes: `THEME_ALLOWLIST` per site plus
      a locked picker in `settings.php`. If no: config-only, simpler.
- [ ] **Is `style-switcher/` customer-facing?** If yes it changes Phase 0
      substantially — you may already have a mechanism to extend rather than replace.
- [ ] **Shared admin or per-church admin?** Separate DBs make it naturally five. One
      login across all five needs a small proxy layer — a separate decision.
- [ ] **How much must themes differ?** If "different palette + logo + hero image"
      is enough, Phase 3 does 95% of the work and Phase 4 collapses to days. If they
      need genuinely different personalities (one editorial, one minimal, one
      image-heavy), budget full Phase 4.

---

## Related

- `docs/MIGRATION-ROADMAP.md` — Laravel rewrite path, member portal, M-Pesa Daraja
- `docs/IDEA.md` — original concept notes
- `database/seed-demo.php` — parameterise this in Phase 6
- `database/roles-schema.sql` — roles schema (seeded by PHP, see `includes/admin-auth.php`)
