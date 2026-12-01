# Test Plan and Results

**Automated run:** `bash tests/run_tests.sh` — run on PHP 8.3.6 (built-in server) + MariaDB 10.11 in the build environment: **49 passed, 0 failed.**
**Not yet done (you must do these):** testing under real Apache/XAMPP on Windows (so `.htaccess` rules are untested), real-browser clicking of the UI, phone/TV layout, and a real smart TV. Mark the "Manual" column yourself.

| # | Area | Steps | Expected | Automated | Manual |
|---|---|---|---|---|---|
| 1 | New visitor | Upload with new name/email + consent | Success, "Thanks <name>", 1 visitor row | PASS | ☐ |
| 2 | Returning visitor | Upload again with same email (even different case) | "Welcome back", no 2nd visitor row, previous photos listed | PASS | ☐ |
| 3 | Multiple uploads | Select 3-10 photos | All saved, progress bar reaches 100% | PASS (10 photos) | ☐ |
| 4 | Invalid file | Upload `.php`, or PHP renamed `.jpg` | Rejected, nothing stored, no visitor created | PASS | ☐ |
| 5 | Oversized | Upload > 5 MB | Rejected with message | PASS (6 MB) | ☐ |
| 6 | Too many | 11th photo in same batch | Refused | PASS | ☐ |
| 7 | Consent | Submit without ticking box | Blocked in browser and by server | PASS (server) | ☐ |
| 8 | Admin auth | Wrong password, then right password | Wrong stays on login; right opens dashboard | PASS | ☐ |
| 9 | Approval | Auto-approve off, upload, approve in admin | Pending photo hidden from TV until approved | PASS | ☐ |
| 10 | Rejection | Reject an approved photo | Disappears from `api/slideshow.php` / TV | PASS | ☐ |
| 11 | Slideshow updates | Keep TV open, upload a photo | New photo appears within the refresh interval (≤10 s), no reload | API feed PASS | ☐ |
| 12 | Concurrent uploads | 8 parallel requests, same new email | 1 visitor row, 8 photos, files = rows | PASS | ☐ |
| 13 | Unauthorised access | Open `admin/dashboard.php` logged out; POST to `api/photo-actions.php` | Redirect to login; HTTP 401 | PASS | ☐ |
| 14 | CSRF | POST upload/admin action without token | Refused | PASS | ☐ |
| 15 | Delete photo / visitor | Delete in admin | Row and file removed; visitor delete cascades | PASS | ☐ |
| 16 | XSS | Name `<script>alert(1)</script>` | Shown as text, not executed | PASS | ☐ |
| 17 | Disable slideshow | Settings → untick enabled | TV shows "paused" | API PASS | ☐ |
| 18 | Direct PHP in uploads | Request `uploads/photos/x.php` on Apache | 403 (uploads/.htaccess) | not tested | ☐ |
| 19 | Mobile layout | Open upload page on a phone | Usable, no sideways scroll | not tested | ☐ |
| 20 | Full screen on TV | Click full-screen button | Page fills screen | not tested | ☐ |
