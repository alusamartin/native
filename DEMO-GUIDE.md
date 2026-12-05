# Demo walkthrough — Grace Fellowship Church Kenya

A clean, believable church is seeded into the database, and the giving books are
built from real statement files. Everything below is meant to be tried in order;
each step says what you should see.

- Public site: <http://localhost/native/>
- Admin: <http://localhost/native/admin/sign-in.php>
- Logins — password `Grace@2026` for all eight:
  `admin` (System Administrator) · `office` (Church Administrator) ·
  `finance` (Finance Officer / Treasurer) · `pastor` (Senior Pastor) ·
  `secretary` (Church Secretary) · `ministry` (Ministry Leader) ·
  `media` (Media & Communications) · `usher` (Ushering & Counting)
- Reset at any time: `php database/seed-demo.php`
- Machine-readable figures: `database/demo-summary.txt` (rewritten on every seed)
- Two-step verification: `admin` must add an authenticator app on first sign-in;
  every account can turn it on under **Two-step verification**. Once on, sign-in
  asks for a six-digit code, and role/account changes ask for the current password
  plus a fresh code. Lost phone: `php database/reset-mfa.php <username>`.

Each login has a role, and the role decides the menu and every screen it may
open. The eight roles and their rights are listed in section 3.11 and can be
changed on **Roles & rights**. Delete the demo logins on **Admin users** before
this goes anywhere near a live congregation.

---

## 1. What is seeded

| Module | Rows | Notes |
| --- | --- | --- |
| Settings | 1 | Paybill 522522 / account GRACEFAMILY, till 987654, theme `vibrant` |
| Site content | 106 keys | Every editable heading, button and paragraph |
| Welcome / About | 1 each | Church story, mission, vision, beliefs |
| Roles | 8 | System Administrator, Pastor, Administrator, Finance, Ushering, Media, Ministry Leader, Secretary |
| Admin users | 5 | One per desk, each in its role |
| Leadership | 6 | Pastor, associate, elder, women's, youth, finance |
| Ministries & groups | 7 | Five ministries, two home groups |
| Sermons | 6 | Five published, one draft (not on the public site) |
| Events | 7 | Five upcoming, two past |
| Event RSVPs | 5 | Against the two soonest events |
| Gallery | 11 | Captions + images |
| News | 6 | Published articles |
| Prayer requests | 7 | `new` and `prayed`, private and shareable |
| Testimonies | 4 | Three approved, one awaiting review |
| Next steps | 5 | Membership, baptism, volunteer, counselling |
| Contact / visit inbox | 5 | Contact messages and visit plans, mixed statuses |
| Newsletter | 8 | Active subscribers |
| Ministry joins | 4 | Join requests |
| Pledges | 9 | Pledged, part-confirmed, fulfilled, cancelled |
| Giving ledger | 35 lines | This month + last month, four channels |
| Statement batches | 3 | M-Pesa paybill, Equity, KCB |
| Audit trail | 14 entries | Imports, category fixes, an exclusion |

---

## 2. The public site, in the order a visitor meets it

| Page | Try this | What you should see |
| --- | --- | --- |
| `index.php` | Scroll the home page | Teal/coral palette, hero stats, service times, welcome quote, values |
| `about.php` | Read the story | 2008 sitting room → 2019 sanctuary, mission, vision, beliefs |
| `our-excos.php` | — | Six leaders with roles, zones, phone, email |
| `programmes.php` | — | Weekly schedule table (left as built-in, not overridden) |
| `ministries.php` | Open a ministry | Seven cards; detail page has leader, day, time, venue, WhatsApp |
| `sermons.php` | Open a sermon | Five published messages; the draft is absent |
| `events.php` | Note the order | Upcoming soonest-first, then past most-recent-first |
| `event-detail.php` | Open the Youth Night | Badge reads "Friday, 27 November 2026", not a raw date |
| `event-detail.php` | RSVP for 2 guests | Confirmation banner; row appears on **Event RSVPs** in admin |
| `gallery.php` | — | 11 captioned photos |
| `news-updates.php` | Open an article | Six articles, images, full body |
| `prayer.php` | Send a request, share a testimony | Both land in admin; testimony says it awaits review |
| `plan-your-visit.php` | Submit a visit | Lands in **Messages** as a visit plan |
| `contact.php` | Submit a message | Lands in **Messages** |
| `get-connected.php` | Choose "Baptism" | Lands in **Next steps** |
| `donate.php` | Read the giving block | Paybill 522522, account GRACEFAMILY, till 987654, real church name |
| `donate.php` | Report a gift you already sent | Creates an `unreviewed` ledger line — check the ledger after |
| `my-giving.php` | Enter a receipt reference | "Received — thank you!" for a known reference, "Pledged" for an open one |
| `watch-live.php` | — | Live/YouTube panel (media fields are intentionally empty) |

Every public form now redirects back to an in-page banner — no JavaScript
`alert()` pop-ups.

---

## 3. The admin, in the order the office works

Sign in as `finance` and use the left menu.

### 3.1 Dashboard — `admin/index.php`
"Needs attention" is per item: new messages, visit plans, prayer requests, pending
testimonies, new next-steps, review-queue money and open pledges. Nothing says
"waiting for a reply" for a record that has no reply field.

### 3.2 The inbox
- **Messages** — 5 rows, contact and visit, statuses new/read.
- **Next steps** — 5 requests; mark one contacted.
- **Prayer requests** — 7; mark one prayed; private ones never appear publicly.
- **Testimonies** — 3 approved (live on `prayer.php`), 1 pending. Approve the
  pending one and it appears on the public page immediately.
- **Event RSVPs** — 5, with guest counts and notes.
- **Ministry joins** — 4.
- **Newsletter** — 8 active subscribers; export CSV works.

### 3.3 Content
Events, news, sermons, ministries, photos, leadership, about, welcome and the
106-key site content editor. Publish the draft sermon or add an event and it
appears on the public site on the next load.

### 3.4 The ushers' sheet — `admin/service-offering.php`
Four Sundays are already counted (KES 44,500 cash). Open the last one: the notes
show the denomination breakdown, the declared M-Pesa and till totals, the service
total and who counted.

**Try:** re-save the same date with the same figures.
**Expect:** "updated", still four sheets — never a fifth line.

### 3.5 Statement import — `admin/import-statements.php`
Files are in `database/demo-statements/`.

**A. Prove duplicates are caught**
Upload `04-resubmit-mpesa-paybill.csv` (identical to the seeded batch), keep every
line, commit.
**Expect:** `imported=0&dupes=12` — no money is counted twice.

**B. Import genuinely new money**
Upload `05-new-mpesa-batch.csv`, keep all six lines, commit.
**Expect:** `imported=6&dupes=0`, KES 24,300 added, month total 282,800.
(This is how you show the system growing; re-run the seed to undo it.)

**C. Paste a bank statement**
Open `06-bank-statement-paste.txt`, copy all of it, paste into the text box with
source "Bank", preview.
**Expect:** four readable lines (three credits, one excise debit), with the
statement text visible for checking before anything is saved.

### 3.6 The ledger — `admin/giving-transactions.php`
28 lines this month. Filter by month, category, source, status; search a payer or
receipt. Two things worth pointing out:

- The **Uncategorised** 7,500 "INWARD CREDIT REF 8841" is waiting for a human.
- One 5,000 line is **excluded** (a processor duplicate). It stays visible and
  auditable but is left out of every total.

Edit a line's category or status and open **Audit trail** — every change is
attributed to the signed-in officer.

### 3.7 Pledges — `admin/manage-pledges.php`
Nine pledges. Esther Njeri's 5,000 is still `pledged`.

**Try:** confirm 5,000 against it.
**Expect:** status becomes fulfilled, one ledger line is created, the month total
goes 258,500 → 263,500.
**Then:** set it back to `pledged`.
**Expect:** the ledger line is kept but marked excluded and the total returns to
258,500. Nothing is ever deleted to fix a figure.

### 3.8 Monthly report — `admin/giving-report.php`
One printable page for the board: received, money out, change on last month, by
category, by channel, review flags, pledge fulfilment, and the statement batches
behind the numbers. **Print / save as PDF** is the report you would hand to the
treasurer.

### 3.9 Export
**Export CSV** on the ledger honours the filters you have applied. Opens in Excel
with a UTF-8 BOM, so names and the shilling sign survive.

### 3.10 Settings and site content
Church name, contacts, giving numbers, socials and the theme palette all drive
the public site. Change the paybill and reload `donate.php` — the page follows.

### 3.11 Roles & rights — `admin/roles.php`
A role is a job in the office, not a person. Each admin account holds exactly one
role, and the role decides both the menu and which screens the system will open.
A refused screen is refused even when its address is typed by hand (`403`), and
the same gate covers the save/delete handlers behind every form.

| Role | For | Rights |
| --- | --- | --- |
| System Administrator | The person who keeps the system itself | All 27, locked so the church cannot lock itself out |
| Senior Pastor | Preaching, care, oversight | Sermons, events, prayer, testimonies, next steps, messages, giving report (read) |
| Church Administrator | Runs the office | Website, events, people, settings, admin users, pledge follow-up |
| Finance Officer / Treasurer | Owns the books | Offerings, imports, ledger, corrections, export, pledges, report |
| Ushering & Counting | Sunday counting team | The service offering sheet only |
| Media & Communications | Sermons, news, photos, site copy | No giving, no settings, no users |
| Ministry Leader | One ministry | Its page, join requests, RSVPs, events |
| Church Secretary | Front desk | Messages, next steps, prayer, newsletter, pledges, RSVPs |

**Try it — the usher's view**
Sign in as `usher`. The menu shows the dashboard and Service offering only.
The dashboard hides the ledger, the amounts and the news/event edit links.
Open `admin/giving-transactions.php` directly → a “Not your desk” page (403).

**Try it — the finance officer's view**
Sign in as `finance`: ledger, imports, report and pledges are open; Page content
and Admin users are not.

**Try it — change what a role can do**
As `admin`, open **Roles & rights**, edit *Church Secretary*, tick
“Testimonies, including approval”, save. Sign in as a secretary — the menu gains
Testimonies immediately, with no re-login. Untick it and it disappears again.

**Try it — create a role**
Name it *Children's Ministry*, tick dashboard, gallery and sermons, save, then
assign it on **Admin users**. Delete the role afterwards; a role with people in
it refuses to be deleted until they are moved.

**Safety rules you can demonstrate**
- A Church Administrator opening **Roles & rights** gets 403 — only a System
  Administrator may change rights.
- A Church Administrator adding a user sees only roles whose rights they hold;
  *System Administrator* is not in the list, and posting its id is refused.
- The roles an administrator can hand out are exactly the rights they hold, so
  nobody can promote themselves.
- The last System Administrator cannot be deleted or moved to another role.
- The System Administrator role is locked: its rights cannot be edited.

---

## 4. Expected figures

After `php database/seed-demo.php`:

| Figure | Amount (KES) |
| --- | --- |
| Received this month | 258,500.00 |
| Money out (bank charge) | 1,250.00 |
| Last month | 75,500.00 |
| Change | +242.4% |
| Waiting for review (4 lines) | 22,860.00 |
| Excluded duplicate | 5,000.00 |
| Offerings: cash posted | 44,500.00 |
| Offerings: mobile declared | 63,500.00 |
| Pledges promised this month | 74,500.00 |
| Pledges confirmed to date | 26,500.00 |
| Open pledges, all months | 47,000.00 |

Where the 258,500 comes from:

| Source | Amount (KES) |
| --- | --- |
| Service offering cash (4 Sundays) | 44,500 |
| M-Pesa paybill statement | 63,500 |
| Equity bank statement | 115,500 |
| Manual cash (tithe + welfare) | 7,000 |
| Online gift | 1,500 |
| Confirmed pledges | 26,500 |
| **Total** | **258,500** |

By channel: bank 115,500 · M-Pesa paybill 63,500 · cash 51,500 · M-Pesa 28,000.

The declared mobile totals on the four offering sheets add up to exactly the
63,500 in the M-Pesa statement, so the ushers' count and the paybill agree. Cash
is posted once from the sheet; the mobile money is posted once from the
statement — that is why nothing is counted twice.

---

## 5. Ten-minute demo for church management

1. **The visitor's view** (2 min) — home page, events with real dates, a sermon,
   the giving page showing the church's own paybill.
2. **The office inbox** (2 min) — a prayer request, a visit plan and a testimony
   waiting for approval; approve it and show it live on the public page.
3. **Sunday's money** (2 min) — the ushers' sheet: cash counted by denomination,
   M-Pesa and till declared, one line in the ledger, never a duplicate.
4. **The bank statement** (2 min) — upload the resubmitted file, show "12 already
   there", then import the new batch and show the total rise.
5. **The board report** (2 min) — monthly report, category and channel split,
   pledge fulfilment, then print it.

The three sentences that land with a treasurer:

- One ledger for cash, M-Pesa and bank — no parallel spreadsheets.
- Duplicates are caught by receipt, amount and day; a wrong figure is corrected
  or excluded with a name against it, never deleted.
- Every month prints a report that reconciles to the statements behind it.

---

## 6. Deliberately left blank

- **Sermon media** — `audio_url`, `video_url`, `youtube_id` are empty, so no
  broken embeds. Add a real recording to see the player.
- **PDF statements** — not read, by design. Upload CSV/TSV/TXT or paste the text.
- **Programmes body** — `tbl_resources` is empty so the built-in weekly schedule
  renders. Saving a body there replaces the schedule.
- **Role scoping** — rights are enforced per screen and per handler, but there is
  no per-ministry data scoping yet: a Ministry Leader can edit any ministry page,
  not only their own.
- **Ads / online users / login attempts** — operational tables, left alone.

## 7. Before a live congregation

1. Delete the demo logins (`office`, `finance`, `pastor`, `secretary`, `ministry`,
   `media`, `usher`) on **Admin users** and set a real password for the System
   Administrator.
2. Re-run `php database/seed-demo.php` is **not** something to do on live data —
   it truncates content and giving tables.
3. Keep `database/demo-statements/` and `database/demo-summary.txt` out of any
   public folder; they are working files for the demo only.
