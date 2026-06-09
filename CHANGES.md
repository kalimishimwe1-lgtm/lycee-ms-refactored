# Refactor v2 — Change Log

## Files Modified / Created

### 1. `register.php` (MODIFIED)
**Removed fields:**
- `password` — no longer collected; default `12345` assigned programmatically on backend
- `password_confirm` — removed with password field
- `parent_name` (Guardian/Parent Name) — removed from form

**Added/kept fields:**
- Full Name (first + last), Email, Phone, Date of Birth, Gender, Level, Nationality
- Parent/Guardian **Phone** (kept — contact number is still required)
- Previous School (optional)
- Province + District (location)
- School selector

**Backend logic:**
- Default password `12345` is `password_hash()`-ed before INSERT — never shown in any input
- Data saves directly to MySQL `registrations` table on submit (auto-save)
- New columns `dob`, `gender`, `prev_school`, `nationality` added via `ALTER TABLE … ADD COLUMN IF NOT EXISTS`
- Registration Number auto-generated: `LYC/YEAR/XXXXXX`

---

### 2. `student/login.php` (MODIFIED)
- Login uses **Registration Number** (e.g. `LYC/2025/XXXXXX`) + password
- Default password `12345` is validated on the **backend** via `password_verify()` — never shown, pre-filled, or hinted at in the HTML password `<input>`
- Account must have `status = 'approved'` to log in
- On success: **immediate redirect** to `student/student_dashboard.php`

---

### 3. `student/student_dashboard.php` (NEW — replaces `student/dashboard.php`)
- Displays a full summary of the student's registration form
- **Conditional Print/PDF buttons:** buttons are shown **only if** `status = 'approved'`
  - Approved → "Print Registration Form" + "Download PDF" buttons are active
  - Not approved → both buttons render as disabled/locked with an explanatory notice
- All student data is fetched fresh from the DB on every load

---

### 4. `admin/login.php` (MODIFIED)
- Credentials: **username = `lycee`**, **password = `lycee123`**
- Validated programmatically on backend; **no `value=`, no `autocomplete="on"`, no placeholder** that reveals credentials
- Falls back to DB `password_hash` check (future-proofing)
- On success: **immediate redirect** to `admin/admin_dashboard.php`

---

### 5. `admin/admin_dashboard.php` (NEW)
- Summary dashboard with stat cards (total / approved / pending / rejected)
- Recent registrations table
- Quick-nav to all admin sections

---

### 6. `database/migrations/004_refactor_v2.sql` (NEW)
```sql
ALTER TABLE registrations
    ADD COLUMN IF NOT EXISTS dob         DATE         NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS gender      VARCHAR(20)  NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS prev_school VARCHAR(200) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS nationality VARCHAR(100) NULL DEFAULT NULL;
```
Also documents how to use `admin_setup.php` to seed `lycee/lycee123`.

---

### 7. `admin_setup.php` (UPDATED)
- Pre-filled with `username=lycee` and instructions for `password=lycee123`
- Use Create or Reset action, then **delete the file immediately**

---

## Security Notes
| Concern | Implementation |
|---|---|
| Default password `12345` | Stored as bcrypt hash; never placed in any HTML input |
| Admin credentials `lycee/lycee123` | Checked string-compare backend; no pre-fill, no autocomplete, no placeholder |
| CSRF tokens | All forms include `csrf_token()` + `csrf_verify()` |
| SQL injection | All queries use prepared statements (MySQLi) |
| Session fixation | `session_regenerate_id(true)` called on every successful login |

---

## Deployment Checklist
1. Run `database/migrations/004_refactor_v2.sql` (or the app will do `ALTER TABLE … ADD COLUMN IF NOT EXISTS` automatically on first registration)
2. Visit `admin_setup.php` → Create admin `lycee` with password `lycee123` → **Delete admin_setup.php**
3. Students register via `register.php` — default password `12345` is set automatically
4. Admin approves from `admin/registrations.php`
5. Student logs in at `student/login.php` with Reg Number + `12345` → redirected to `student/student_dashboard.php`
6. Print/PDF buttons appear on the dashboard only after admin sets `status = 'approved'`
