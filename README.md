# Visitor Photo Slideshow

A PHP + MySQL web app. Visitors enter their name and email, give consent and upload photos. Approved photos play automatically (with the visitor's name) on a full-screen TV/computer slideshow. Returning visitors are recognised by email, so their earlier photos play too. An admin panel manages visitors, photos and settings.

**Deployed link:** _none (runs locally on XAMPP)_

## Features
- Upload page: name, email, multi-photo upload (JPG/PNG/WEBP, 5 MB each, max 10 per upload), previews, progress bar, mandatory consent checkbox
- Returning visitors identified by email (no duplicate records)
- TV slideshow: full screen, fade transitions, name caption, 7 s per photo (configurable), AJAX polling for new photos, welcome screen when empty, no needless repeats
- Admin: login/logout, statistics, visitor list + details, approve / reject / delete photos, delete visitors, settings (duration, on/off, auto-approve, password change)
- Security: PDO prepared statements, CSRF tokens, output escaping, real MIME checks, random filenames, no script execution in `uploads/`, `password_hash`

## Tech stack
PHP 8.2+, MySQL 8 / MariaDB, PDO, HTML5, CSS3, JavaScript (Fetch/XHR), Bootstrap 5 and Bootstrap Icons (local copies in `assets/vendor`, no internet or API keys needed), XAMPP/Apache.

## Installation (Windows + XAMPP)
1. Install XAMPP (PHP 8.2 or newer). Open **XAMPP Control Panel** and **Start Apache** and **MySQL**.
2. Unzip `Visitor-Photo-Slideshow.zip` and copy the folder `visitor-photo-slideshow` to `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin → **Import** tab → choose `database.sql` → **Go**. This creates the database `visitor_slideshow`, all tables, settings and the admin account.
4. (Only if your MySQL has a password or non-default settings) copy `.env.example` to `.env` and edit it. XAMPP default (user `root`, empty password) needs no `.env`.
5. **Raise upload limits** (recommended): edit `C:\xampp\php\php.ini`, set `upload_max_filesize = 6M` and `post_max_size = 12M`, save, then **Stop/Start Apache**. The browser sends one photo per request, so each request only needs to fit a single 5 MB photo.
6. Make sure the `extension=fileinfo` line in `php.ini` is not commented out (it is enabled by default in XAMPP).

## Run it
| What | URL |
|---|---|
| Home | http://localhost/visitor-photo-slideshow/ |
| Upload page | http://localhost/visitor-photo-slideshow/upload.php |
| **TV slideshow** | http://localhost/visitor-photo-slideshow/slideshow.php |
| Admin login | http://localhost/visitor-photo-slideshow/admin/login.php |

To show it on a TV/other computer on the same Wi-Fi, use your PC's IP instead of `localhost` (find it with `ipconfig`, e.g. `http://192.168.1.20/visitor-photo-slideshow/slideshow.php`) and press the full-screen button (top right, appears when you move the mouse). The welcome screen shows the upload address.

## Default admin login
Username `admin`, password `ChangeMe@123`. **Change it immediately:** Admin → Settings → Change password.

## Tests
- Automated: `bash tests/run_tests.sh` (needs curl, PHP CLI and a running site; see `TEST_PLAN.md`)
- Manual plan and recorded results: `TEST_PLAN.md`

## Git history (assignment requirement)
Make regular commits as you learn each part, e.g. `git init`, then one commit per phase: database, auth, upload, admin, slideshow, docs, tests.

## Project layout
`admin/` admin pages · `api/` JSON endpoints · `assets/` CSS, JS, Bootstrap · `config/` DB connection · `includes/` shared PHP · `uploads/photos/` stored images · `tests/` test script · `database.sql`
