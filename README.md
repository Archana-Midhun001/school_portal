# Dr. Yesodharan's Arsha International Model School — Secure Online Class Portal (Classes 1 to 8)

## Security Features Included
- **CSRF Protection:** Synchronizer tokens (`csrf_token()`) validated via `hash_equals()` on all POST state-changing forms (login, video upload, video deletion, student creation, student update).
- **Session Hardening:** `HttpOnly`, `SameSite=Strict`, `use_strict_mode=1`, `session_regenerate_id(true)` on login, and automatic 30-minute inactivity timeout.
- **Login Brute-Force Throttling:** Tracks failed attempts per IP + username in MySQL (`login_attempts`) and locks out for 15 minutes after 5 failed attempts.
- **SQL Injection Prevention:** 100% prepared statements (`$conn->prepare()` + `bind_param()`) with `MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT`.
- **Secure File Upload & Protected Video Streaming:**
  - Server-side MIME inspection (`finfo_file()`), extension allowlist (`mp4`, `webm`, `ogg`), random 32-char hex filenames (`bin2hex(random_bytes(16))`), and `.htaccess` disabling script execution in `uploads/`.
  - Videos are served through `stream_video.php`, which verifies that the user is logged in and that students can only stream videos belonging to their assigned `class_id`.
- **Security Headers & XSS Escaping:** `X-Frame-Options`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Content-Security-Policy`, and `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` on all output.

## XAMPP Installation
1. Extract `arsha_school_portal_v2` into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin` and import `database.sql` (creates `arsha_school_db`).
4. In `C:\xampp\php\php.ini`, set:
   ```ini
   upload_max_filesize = 500M
   post_max_size = 510M
   max_execution_time = 300
   ```
   and restart Apache.
5. Open `http://localhost/arsha_school_portal_v2/index.php`.

## Default Credentials
- **Admin:** Username `admin` | Password `password123`
- **Sample Student (Class 1):** Username `stu01` | Password `password123`
