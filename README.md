# Dr. Yesodharan's Arsha International Model School — Secure Online Class Portal

A secure PHP/MySQL online class portal supporting **Classes 1 to 8** across **7 subjects** with chapter- and subject-wise video lessons (MP4, WebM, OGG, or YouTube embeds) and strict **Admin Dashboard (`admin/`)** account/content management.

---

## Security Features Included

* **CSRF Protection:** Synchronizer tokens (`csrf_token()`) validated via `hash_equals()` on all `POST` state-changing forms (login, video upload, video deletion, user creation, user updates, and deletions).
* **Session Hardening:** `HttpOnly`, `SameSite=Strict`, `use_strict_mode=1`, `session_regenerate_id(true)` on login, reverse-proxy HTTPS cookie flag support (`HTTPS` and `HTTP_X_FORWARDED_PROTO`), and an automatic **30-minute** inactivity timeout.
* **Login Brute-Force Throttling:** Tracks failed attempts per IP and username in MySQL (`login_attempts`) and locks out after 5 failed attempts for 15 minutes.
* **SQL Injection Prevention:** Prepared statements (`$conn->prepare()` + `bind_param()`) with `MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT`.
* **Secure File Upload & Protected Video Streaming:**
  * Server-side MIME type inspection (`finfo_file()`), extension allowlist (`mp4`, `webm`, `ogg`), random 32-char hex filenames (`bin2hex(random_bytes(16))`), orphaned file cleanup on failed database inserts, and `.htaccess` script execution rules in `uploads/`.
  * Uploaded videos stream through `stream_video.php`, verifying authentication and restricting students to their assigned `class_id`.
* **Security Headers & XSS Escaping:** `X-Frame-Options`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, and `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` via `e()` on rendered output.

---

## XAMPP Installation

1. Extract `arsha_school_portal_v2` into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin` and import `database.sql` (creates `arsha_school_db`).
4. *(Optional)* Copy `config/env.example.php` to `config/local.php` or set `ARSHA_DB_*` environment variables if you do not use default XAMPP MySQL credentials.
5. In `C:\xampp\php\php.ini`, update upload and execution limits and restart Apache:
   ```ini
   upload_max_filesize = 500M
   post_max_size = 510M
   max_execution_time = 300
   ```
6. Open `http://localhost/arsha_school_portal_v2/index.php`.

---

## Default Credentials

* **Admin:** Username `admin` | Password `password123`
* **Sample Student (Class 1):** Username `stu01` | Password `password123`

`#school_portal`
