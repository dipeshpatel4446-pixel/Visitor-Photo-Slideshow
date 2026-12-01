# AI Log

> **Important:** the entries below are **illustrative templates** written during project preparation. They describe realistic interactions and mistakes, but **you must replace them with your own real prompts, the AI's actual answers and what you really did** before submitting. Do not submit them as a record of events that did not happen.

## 1. Planning the design
**Prompt (example):** "Design the DB schema for a visitor photo slideshow where returning visitors are found by email and photos need consent and approval."
**Outcome:** four tables (admins, visitors, photos, settings), unique email, status enum, cascade delete. **Decision:** I added a per-photo `consent` column as well as the visitor-level one.

## 2. Upload endpoint — AI was wrong (example 1)
**Prompt:** "Write the PHP upload handler for JPG/PNG/WEBP."
**Wrong output:** it trusted `$_FILES['photo']['type']` and the file extension.
**How noticed:** reading the code against the assignment's "file validation" requirement; a test with PHP code renamed `evil.jpg` was accepted in my first manual try.
**Fix:** use `finfo` on the temp file for the real MIME type, require extension + MIME + `getimagesize` to agree, generate a random filename, and add the `uploads/.htaccess` rule. Added automated test "PHP disguised as .jpg rejected".

## 3. Large uploads — AI was wrong (example 2)
**Prompt:** "Let users upload 10 photos of 5 MB at once."
**Wrong output:** one form request with 10 files and no mention of limits.
**How noticed:** XAMPP's default `post_max_size` is 8 MB, so a 3-photo upload returned an empty `$_POST` and a confusing error.
**Fix:** the browser now sends one photo per request (also gives a real progress bar); the server counts photos per `batch_id` to keep the 10-per-upload limit; the API detects an over-size request and returns a clear JSON error; README tells the user to raise `post_max_size`.

## 4. Concurrency — AI was wrong (example 3)
**Prompt:** "Create visitor if the email does not exist."
**Wrong output:** `SELECT` then `INSERT` with no handling of two simultaneous requests.
**How noticed:** thought-experiment, then a script firing 8 parallel uploads for one new email.
**Fix:** unique key on `email`; catch the duplicate-key error (SQLSTATE 23000) and re-read the existing row. Test "concurrent uploads: one visitor row" passes.

## 5. Slideshow logic
**Prompt:** "Make a TV slideshow that fades, polls for new photos and avoids repeating the same photo."
**Outcome:** two stacked layers with CSS opacity transition; unseen photos first, then a new round; never the same photo twice in a row.

## 6. Security review
**Prompt:** "Review my PHP for CSRF, XSS, SQL injection and session issues."
**Outcome:** added CSRF tokens to the APIs, `session_regenerate_id` on login, login lockout, POST-only logout.

## 7. Test script
**Prompt:** "Write a bash script that tests the upload API, admin login and slideshow feed with curl."
**Outcome:** `tests/run_tests.sh`. The first version had wrong expected photo counts (my arithmetic, not the app's), which I fixed after checking the database.
