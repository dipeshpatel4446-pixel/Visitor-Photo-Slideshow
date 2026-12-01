<?php
// POST endpoint: receives name, email, consent, batch_id and photos[]; always answers with JSON.
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only.'], 405);

    // If the whole request is bigger than php.ini post_max_size, PHP silently empties $_POST.
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0)
        json_out(['ok' => false, 'error' => 'The upload is too large for the server (check post_max_size in php.ini).'], 413);

    if (!csrf_valid()) json_out(['ok' => false, 'error' => 'Security token expired. Please reload the page and try again.'], 419);

    // ---- 1. Validate text fields ----
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $batch = (string)($_POST['batch_id'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) json_out(['ok' => false, 'error' => 'Please enter your full name (2-100 characters).'], 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) json_out(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
    if (($_POST['consent'] ?? '') !== '1') json_out(['ok' => false, 'error' => 'You must agree to the photo display consent before uploading.'], 422);
    if (!preg_match('/^[a-f0-9]{16,32}$/', $batch)) json_out(['ok' => false, 'error' => 'Invalid upload batch.'], 422);

    // ---- 2. Normalise $_FILES['photos'] into a simple list ----
    $files = [];
    if (!empty($_FILES['photos'])) {
        $f = $_FILES['photos'];
        if (is_array($f['name'])) {
            foreach ($f['name'] as $i => $n) $files[] = ['name' => $n, 'tmp' => $f['tmp_name'][$i], 'size' => $f['size'][$i], 'error' => $f['error'][$i]];
        } else {
            $files[] = ['name' => $f['name'], 'tmp' => $f['tmp_name'], 'size' => $f['size'], 'error' => $f['error']];
        }
    }
    if (!$files) json_out(['ok' => false, 'error' => 'Please choose at least one photo.'], 422);
    if (count($files) > MAX_FILES_PER_UPLOAD) json_out(['ok' => false, 'error' => 'You can upload at most ' . MAX_FILES_PER_UPLOAD . ' photos at a time.'], 422);

    $pdo = db();

    // Server-side cap per batch and per day (the browser sends files one by one, so we count in the DB)
    $st = $pdo->prepare('SELECT COUNT(*) FROM photos WHERE batch_id = ?');
    $st->execute([$batch]);
    if ((int)$st->fetchColumn() + count($files) > MAX_FILES_PER_UPLOAD)
        json_out(['ok' => false, 'error' => 'Maximum ' . MAX_FILES_PER_UPLOAD . ' photos per upload reached.'], 422);

    // ---- 3. Validate every file BEFORE touching the database ----
    $valid = []; $errors = [];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($files as $f) {
        $label = mb_substr(basename((string)$f['name']), 0, 60);
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $msg = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'is larger than 5 MB' : 'could not be uploaded (error ' . $f['error'] . ')';
            $errors[] = "$label $msg."; continue;
        }
        if (!is_uploaded_file($f['tmp'])) { $errors[] = "$label was not a valid upload."; continue; }
        if ($f['size'] <= 0) { $errors[] = "$label is empty."; continue; }
        if ($f['size'] > MAX_FILE_BYTES) { $errors[] = "$label is larger than 5 MB."; continue; }
        $mime = $finfo->file($f['tmp']);                         // real type from file content
        $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        if (!isset(ALLOWED_MIME[$mime]) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) { $errors[] = "$label is not a valid JPG, PNG or WEBP image."; continue; }
        if (@getimagesize($f['tmp']) === false) { $errors[] = "$label is not a readable image."; continue; }
        $valid[] = ['tmp' => $f['tmp'], 'size' => (int)$f['size'], 'orig' => $label, 'mime' => $mime, 'ext' => ALLOWED_MIME[$mime]];
    }
    if (!$valid) json_out(['ok' => false, 'error' => $errors[0] ?? 'No valid photos.', 'errors' => $errors], 422);

    // ---- 4. Find or create the visitor (email identifies a returning visitor) ----
    $st = $pdo->prepare('SELECT id, name FROM visitors WHERE email = ?');
    $st->execute([$email]);
    $visitor = $st->fetch();
    $returning = (bool)$visitor;
    if (!$visitor) {
        try {
            $ins = $pdo->prepare('INSERT INTO visitors (name, email, consent_given, consent_at) VALUES (?, ?, 1, NOW())');
            $ins->execute([$name, $email]);
            $visitor = ['id' => (int)$pdo->lastInsertId(), 'name' => $name];
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;           // two people registered the same email at once
            $st->execute([$email]); $visitor = $st->fetch(); $returning = true;
        }
    } else {
        $pdo->prepare('UPDATE visitors SET consent_given = 1, consent_at = NOW(), last_visit_at = NOW() WHERE id = ?')->execute([$visitor['id']]);
    }
    $vid = (int)$visitor['id'];

    $st = $pdo->prepare('SELECT COUNT(*) FROM photos WHERE visitor_id = ? AND created_at > (NOW() - INTERVAL 1 DAY)');
    $st->execute([$vid]);
    if ((int)$st->fetchColumn() + count($valid) > MAX_PHOTOS_PER_VISITOR_DAY)
        json_out(['ok' => false, 'error' => 'Daily upload limit reached. Please come back tomorrow.'], 429);

    // ---- 5. Save files + rows ----
    $status = get_settings()['auto_approve'] === '1' ? 'approved' : 'pending';
    $ins = $pdo->prepare('INSERT INTO photos (visitor_id, batch_id, filename, original_name, mime_type, size_bytes, consent, status) VALUES (?,?,?,?,?,?,1,?)');
    $saved = [];
    foreach ($valid as $v) {
        $fname = bin2hex(random_bytes(16)) . '.' . $v['ext'];   // original name is never used on disk
        if (!move_uploaded_file($v['tmp'], UPLOAD_DIR . $fname)) { $errors[] = $v['orig'] . ' could not be saved on the server.'; continue; }
        try {
            $ins->execute([$vid, $batch, $fname, $v['orig'], $v['mime'], $v['size'], $status]);
            $saved[] = ['filename' => $fname, 'url' => photo_url($fname)];
        } catch (Throwable $ex) {
            delete_photo_file($fname);                            // no orphan files
            $errors[] = $v['orig'] . ' could not be recorded.';
        }
    }
    if (!$saved) json_out(['ok' => false, 'error' => 'Saving failed. Please try again.', 'errors' => $errors], 500);

    // Previously approved photos of this visitor (already public on the TV), excluding this batch
    $st = $pdo->prepare("SELECT filename FROM photos WHERE visitor_id = ? AND status = 'approved' AND consent = 1 AND batch_id <> ? ORDER BY id DESC LIMIT 12");
    $st->execute([$vid, $batch]);
    $previous = array_map(fn($r) => photo_url($r['filename']), $st->fetchAll());

    json_out(['ok' => true, 'returning' => $returning, 'visitor_name' => $visitor['name'], 'status' => $status,
              'uploaded' => $saved, 'errors' => $errors, 'previous' => $previous]);
} catch (Throwable $ex) {
    error_log('upload error: ' . $ex->getMessage());
    json_out(['ok' => false, 'error' => 'Server error. Please try again.'], 500);
}
