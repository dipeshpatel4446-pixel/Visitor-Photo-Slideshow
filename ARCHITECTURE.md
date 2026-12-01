# Architecture

## Stack and reasons
| Choice | Reason |
|---|---|
| PHP 8.2 (plain, no framework) | Required; runs on XAMPP; easy for a beginner to read |
| MySQL/MariaDB + PDO | Required; PDO gives prepared statements (SQL-injection protection) |
| Bootstrap 5 (local files) | Responsive UI without custom grid code; works offline on a TV |
| Fetch/XHR + polling | A smart-TV browser needs no WebSocket server; polling every 10 s is simple and reliable |
| One photo per upload request | Avoids PHP's `post_max_size` limit and gives a real progress bar |

## System diagram
```mermaid
flowchart LR
  V[Visitor browser<br/>upload.php + upload.js] -->|POST photo, name, email, consent| U[api/upload.php]
  U --> FS[(uploads/photos)]
  U --> DB[(MySQL visitor_slideshow)]
  TV[TV browser<br/>slideshow.php + slideshow.js] -->|GET every ~10s| S[api/slideshow.php]
  S --> DB
  TV -->|img src| FS
  A[Admin browser<br/>admin/*.php] -->|session login| DB
  A -->|approve / reject / delete + CSRF| P[api/photo-actions.php]
  P --> DB
  P --> FS
```

## Database schema
```mermaid
erDiagram
  visitors ||--o{ photos : "has many"
  visitors { int id PK
    varchar name
    varchar email UK
    tinyint consent_given
    datetime consent_at
    timestamp created_at
    timestamp last_visit_at }
  photos { int id PK
    int visitor_id FK
    varchar batch_id
    varchar filename UK
    varchar original_name
    varchar mime_type
    int size_bytes
    tinyint consent
    enum status "pending|approved|rejected"
    timestamp created_at
    datetime reviewed_at }
  admins { int id PK
    varchar username UK
    varchar password_hash }
  settings { varchar setting_key PK
    varchar setting_value }
```
`photos.visitor_id` → `visitors.id` with **ON DELETE CASCADE**. Indexes: `(status, consent)` for the slideshow query, `visitor_id`, `batch_id`. `settings` holds `slideshow_duration`, `slideshow_enabled`, `auto_approve`, `poll_interval`.

## Upload workflow
1. Browser checks type/size, shows previews, requires consent checkbox.
2. For each photo it sends one POST (name, email, consent, batch id, CSRF token) with a progress bar.
3. Server: CSRF check → validate name/email/consent → validate file (upload error, size, real MIME via `finfo`, extension, `getimagesize`) **before** touching the DB.
4. Find visitor by email, or insert (duplicate-key race handled). Returning visitor → `returning: true`.
5. `move_uploaded_file` to a random name; insert photo row (`approved` or `pending` by setting); if the insert fails the file is deleted.
6. JSON reply: visitor name, returning flag, uploaded photos, errors, previous approved photos.

## Slideshow workflow
1. `slideshow.php` loads; `slideshow.js` calls `api/slideshow.php` (approved + consented photos only, plus duration, enabled flag).
2. It shows unseen photos first, then reshuffles; never the same photo twice in a row if others exist; two stacked layers cross-fade.
3. Every poll interval it fetches again, so new/removed photos take effect without reload. No photos → welcome screen. Disabled → "paused" screen.

## Security summary
CSRF tokens on all POSTs · prepared statements · `htmlspecialchars` output escaping · session cookie HttpOnly + SameSite · `session_regenerate_id` on login · login lockout after 5 failures · `.htaccess` blocks script execution in `uploads/` and denies `config/`, `includes/`, `tests/`, `.env`, `*.sql`.
