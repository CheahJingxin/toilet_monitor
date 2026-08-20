# Toilet Cleanliness Monitoring App

A college-wide PHP + MySQL system for tracking toilet check-in/check-out
with photographic evidence and cleanliness comments.

## Features

- **Admin**
  - Add / edit / delete student accounts
  - Add / edit / delete toilets (name/number, location)
  - Assign one or many toilets to each student (many-to-many)
  - View complete usage & cleanliness history for all toilets, with
    filters by toilet, student, and date range
  - View full session detail: check-in/out time, photos, comments
- **Student**
  - Logs in with the account created by Admin, sets their own password
    on first login (and can change it any time)
  - Sees only the toilet(s) assigned to them (auto-opens if only one)
  - Check In: records time automatically, upload multiple "before" photos,
    add a comment
  - Check Out: only allowed if the student has an active Check-In for
    that toilet; records time automatically, upload multiple "after"
    photos, add a comment
  - Views shared history for a toilet (all students' past visits)

## Data Integrity Rules

- A user **cannot** Check Out unless they already have an **active**
  Check-In for that same toilet (enforced server-side, checked again
  right before the update to avoid race conditions / double-submits).
- Once a session is checked out (`status = 'completed'`), its check-in
  fields are never modified again — only the check-out fields are filled
  in once. Completed sessions are treated as permanent history.

## Database Structure

```
users            -- admin & student accounts
toilets          -- master list of toilets (code, name, location)
user_toilets     -- many-to-many: which students can access which toilets
toilet_sessions  -- one row per check-in/check-out visit
session_photos   -- multiple photos per session (type: checkin/checkout)
```

## Setup Instructions

1. **Create the database and import the schema**
   ```sql
   CREATE DATABASE toilet_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```bash
   mysql -u root -p toilet_monitor < schema.sql
   ```
   This also creates a default Admin account:
   - Username: `admin`
   - Password: `admin123`

   **Change this password immediately after your first login.**

2. **Configure the app**
   Open `config.php` and set your database credentials and `BASE_URL`
   (the folder the app is served from, e.g. `/toilet-monitor`, or `''`
   if served from the web root).

3. **Deploy the files**
   Copy the whole folder to your PHP web server (Apache/Nginx + PHP 7.4+
   with the `mysqli` and `fileinfo` extensions enabled).

4. **Make the uploads folder writable**
   ```bash
   chmod -R 755 uploads
   ```
   (or 775/777 depending on your server user, just make sure PHP can
   write to it)

5. **Log in**
   Visit `http://yourserver/toilet-monitor/login.php`, log in as
   `admin` / `admin123`, then:
   - Add toilets (Manage Toilets)
   - Add students (Manage Students) — a temporary password is shown
     after creation (default `Passw0rd` if left blank)
   - Assign toilets to students (Assign Toilets)

6. **Students log in**
   They use the username/temp password given by Admin, and are
   immediately prompted to set their own password.

## Folder Structure

```
toilet-monitor/
├── config.php              # DB & app config — EDIT THIS
├── schema.sql               # Database schema + seed admin account
├── index.php                 # Redirects to the right dashboard
├── login.php / logout.php
├── change_password.php
├── includes/
│   ├── functions.php         # Shared helpers (auth, uploads, queries)
│   ├── header.php / footer.php
├── admin/
│   ├── dashboard.php
│   ├── users.php              # Add/edit/delete students
│   ├── toilets.php            # Add/edit/delete toilets
│   ├── assign.php             # Assign toilets to students
│   ├── history.php            # Full history with filters
│   └── session_detail.php     # One session's full detail
├── user/
│   ├── dashboard.php          # Assigned toilets list
│   ├── toilet.php             # A toilet's check-in/out status
│   ├── checkin.php
│   ├── checkout.php
│   └── history.php            # Shared history for one toilet
├── assets/style.css
└── uploads/                   # Uploaded photos are saved here
```

## Notes / Suggested Improvements

- This build focuses on the core workflow you described. For a
  production rollout you may also want: CSRF tokens on forms, image
  thumbnailing/compression on upload, pagination on long history lists,
  email/SMS notifications, and an audit log of admin actions.
