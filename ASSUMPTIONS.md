# Assumptions

| # | Gap in the requirements | Choice made | Why |
|---|---|---|---|
| 1 | How to identify a returning visitor | **Email address** (lower-cased, unique in DB). No password. Existing name is kept. | Simple, no accounts. Weakness: anyone typing another person's email adds photos under that person; they only see that person's already-public photos, never private data. Acceptable for a low-risk event. |
| 2 | When does a photo reach the TV? | New photos are **auto-approved** by default so they play "as soon as upload completes". Admin can **reject/delete** any photo at any time, or turn auto-approve **off** (then photos stay *pending* until approved). | Meets the brief but still gives moderation control. |
| 3 | Max file size | **5 MB** per image, checked in browser and server. | Typical phone photo size; protects disk and bandwidth. |
| 4 | Max photos | **10 per upload batch**, enforced server-side by a batch id, plus **100 per visitor per day**. | Stops accidental floods and simple abuse. |
| 5 | Allowed types | JPG, JPEG, PNG, WEBP. Real MIME type (`finfo`), extension and `getimagesize` must all agree. | A renamed `.php` file is not an image. |
| 6 | Slideshow duration | **7 seconds** per photo (admin can set 2-120). Fade 1.2 s. | Per the brief. |
| 7 | TV refresh | The TV page asks the server for the list every **10 s** (admin-configurable 3-120). New photos are shown first. | Simple AJAX polling; works on any smart-TV browser. |
| 8 | Consent | A mandatory checkbox per upload; stored on the visitor (`consent_given`, `consent_at`) and on each photo (`consent`). Only photos that are **approved AND consented** are public. Name is shown with the photo. | Photos of people are shown publicly; consent is recorded. Admins can remove on request. |
| 9 | Concurrent uploads | Random 32-hex filenames (no collisions), unique constraints, duplicate-email race handled by catching the unique-key error and re-reading the row. Tested with 8 parallel uploads. | Several people uploading at once must not corrupt data. |
| 10 | Retention / deletion | Photos are kept until an admin deletes them. Deleting a photo removes the file and row; deleting a visitor removes all their photos (DB cascade + files). No automatic expiry. | Simple; a real event would add an expiry date. |
| 11 | Admin accounts | One seeded admin (`admin` / `ChangeMe@123`), password changeable in Settings. No registration page. | Admin accounts should not be self-service. |
| 12 | Minors / age | Not verified. The consent text asks the uploader to confirm they have the right to share the photos. | Out of scope; documented as a limitation. |
| 13 | Hosting | Local XAMPP, HTTP. No HTTPS in the default setup. | Per the brief; use HTTPS in production. |
| 14 | Images are not re-encoded or resized | Stored as uploaded after validation. EXIF data (e.g. GPS) is not stripped. | Needs the GD extension; listed as future work. |
