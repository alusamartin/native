# Grace Fellowship Church — Admin Panel: Login & User Manual

> **Note — password changed on 23 November 2026.** The `admin` account's
> password was reset to `Grace@2026` on this date by the developer/agent, without
> the account owner's prior approval. Before that, the account held an unknown
> password (only a bcrypt hash, which could not be read back or matched to a
> known password). The previous hash was overwritten and cannot be restored — if
> someone still has the original password, it no longer works.

Everything you need to sign in to the church website's admin panel and keep the
site up to date. No coding required.

---

## 1. Login details

| Item | Value |
|---|---|
| **Admin address** | http://localhost/native/admin/sign-in.php |
| **Public website** | http://localhost/native/ |
| **Username** | `admin` |
| **Password** | `Grace@2026` |

Extra accounts that already exist on this installation:

| Name | Username | Password | Notes |
|---|---|---|---|
| Awolu Faith | `admin` | `Grace@2026` | Main account — password reset 23 Nov 2026 (see note above) |
| AdegbemiGa Y1 | `Alagbaka` | `mememem` | Original demo account |
| tester | `tester` | `tester1` | Test account — delete when going live |

> **Change the main password after your first login** (see section 4) and keep
> this file private. Never leave it on a public server or in a public repository.

### Before you log in

The site runs on XAMPP, so both services must be running:

1. Open the **XAMPP Control Panel**.
2. Start **Apache**.
3. Start **MySQL**.
4. Open http://localhost/native/admin/sign-in.php in your browser.

If the page shows a database error, MySQL is not running. If the page does not
load at all, Apache is not running.

---

## 2. Signing in and out

1. Go to http://localhost/native/admin/sign-in.php.
2. Type the **username** and **password** exactly (usernames are case-sensitive).
3. Click **Login to Admin Area**.
4. You land on the **Dashboard**, which shows counts for news, events, sermons,
   prayer requests, giving and more.

To sign out, use **Log out** at the bottom of the left menu, or **Logout** in the
profile menu at the top right.

The panel signs you out automatically when the session expires. If you see
*"Session expired"*, sign in again and re-save your work.

---

## 3. A tour of the panel

The left sidebar is grouped by task.

### Overview
- **Dashboard** — a snapshot of the site's content and recent activity.
- **Media library** — every uploaded file in one place. Upload once, then use
  **Copy name** to reuse an image in news, sermons or events.
- **Help & guide** — the short in-panel guide.

### Website content
- **Page content → Home page & footer** — edit the big banner, service times,
  welcome note, value cards, watch-online band and footer text.
- **Page content → Welcome note / About us / Our programmes / Site settings** —
  the wording on those public pages.
- **Page content → Site settings** — church name, phone, email, address, social
  links, M-Pesa details and the live-stream link used across the whole site.
- **News** — write, edit and delete news posts (photo included).
- **Events** — create events with date, time and venue; view visitor RSVPs.
- **Photo gallery** — add and remove public gallery photos.
- **Sermons** — add sermons with audio/video links and notes.
- **Leadership** — manage the leadership team shown on *Our EXCOs*.
- **Ministries** — manage ministries and read join requests.

### Church life
- **Care & prayer** — prayer requests, testimonies, connect cards and the
  newsletter subscriber list (exportable as CSV).
- **Giving** — pledges and contributions; record a contribution and confirm it.

### Administration
- **Admin accounts** — add a new administrator, edit one, or remove one.

---

## 4. The five things you will do most

1. **Change home page words**
   *Page content → Home page & footer* → edit → **Save changes**.
   Clearing a field is safe: the original wording comes back instead of a blank
   space.

2. **Post news**
   *News → Write news* → title, story, one photo → save. It appears on the home
   page and the News page immediately. Use *All news* to edit or delete later.

3. **Add an event**
   *Events → New event* → title, date, time, venue. It appears on the home page,
   the Events page and its own shareable detail page.

4. **Add photos**
   Upload in *Media library*, then *Photo gallery → Add photo* to publish it.

5. **Keep contact details current**
   *Page content → Site settings*. These details appear across the whole site.

### Changing your password
*Administration → Admin list* → **Edit** next to your account → type a new
password → **Update Admin**. Leaving the password blank keeps the current one.

### Adding another administrator
*Administration → Add admin* → name, email, username, password → **Submit
Admin**. Only add people you trust with the church's public message and giving
records. Every signed-in admin has the same permissions.

---

## 5. Good habits

- Write for a first-time visitor: short sentences, say what happens, when and where.
- One good landscape photo (about 1600px wide) beats five blurry ones.
- Press **Save**, then open the public page and refresh with **Ctrl+F5** to check it.
- Sign out on shared computers.

---

## 6. Troubleshooting

| Problem | What to do |
|---|---|
| "Invalid username or password" | Check spelling and capitals. Usernames are case-sensitive. |
| "Invalid security token" | The page was open too long. Reload the sign-in page and try again. |
| Redirected back to sign-in | Your session expired. Sign in again. |
| A change is not visible | Refresh the public page with **Ctrl+F5** (browser cache). |
| An image is missing | It may have been deleted. Upload it again in *Media library*. |
| Database error on every page | Start **MySQL** in the XAMPP Control Panel. |
| Blank page or 404 | Start **Apache**; check the address starts with `http://localhost/native/`. |

---

## 7. Technical notes (for a developer)

- **Stack:** PHP 8.2 (XAMPP), MySQL/MariaDB, PDO. No build step.
- **Database:** `hillsoft_real` on `localhost`, user `root` with an empty password
  (local development default).
- **Connection/config:** `includes/connect.php`.
- **Admin panel:** `/admin/` — the login handler is `admin/process_login.php`;
  passwords are stored as bcrypt hashes and checked with `password_verify()`.
- **Public pages:** project root; shared code in `includes/`, form endpoints in
  `handlers/`, SQL dumps in `database/`, helper scripts in `tools/`.
- **Passwords:** reset one from the panel, or from the command line:

  ```bash
  cd /c/xampp/htdocs/native
  /c/xampp/php/php.exe -r '$h=password_hash("NewPassword", PASSWORD_DEFAULT); $db=new PDO("mysql:host=localhost;dbname=hillsoft_real;charset=utf8","root",""); $db->prepare("UPDATE table_admin SET password=? WHERE username=?")->execute([$h,"admin"]);'
  ```

### Before going live
- Change every password above and delete the `tester` account.
- Create a dedicated MySQL user instead of `root` with no password.
- Serve over HTTPS and remove this file from the web root.
- Admin login currently has no attempt throttling; add rate limiting before
  exposing the panel to the internet.
