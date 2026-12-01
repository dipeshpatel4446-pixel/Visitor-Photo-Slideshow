<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash('error', 'Security token expired. Please try again.'); redirect('admin/settings.php'); }
    if (($_POST['form'] ?? '') === 'slideshow') {
        $dur = (int)($_POST['slideshow_duration'] ?? 0); $poll = (int)($_POST['poll_interval'] ?? 0);
        if ($dur < 2 || $dur > 120 || $poll < 3 || $poll > 120) flash('error', 'Duration must be 2-120 seconds and refresh interval 3-120 seconds.');
        else {
            save_setting('slideshow_duration', (string)$dur); save_setting('poll_interval', (string)$poll);
            save_setting('slideshow_enabled', isset($_POST['slideshow_enabled']) ? '1' : '0');
            save_setting('auto_approve', isset($_POST['auto_approve']) ? '1' : '0');
            flash('success', 'Settings saved.');
        }
    } elseif (($_POST['form'] ?? '') === 'password') {
        $st = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?'); $st->execute([$_SESSION['admin_id']]); $hash = $st->fetchColumn();
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify((string)($_POST['current_password'] ?? ''), (string)$hash)) flash('error', 'Current password is incorrect.');
        elseif (strlen($new) < 8) flash('error', 'New password must be at least 8 characters.');
        elseif ($new !== ($_POST['confirm_password'] ?? '')) flash('error', 'New passwords do not match.');
        else {
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
        }
    }
    redirect('admin/settings.php');
}
$s = get_settings();
$pageTitle = 'Settings'; $admin = true;
include __DIR__ . '/../includes/header.php';
?>
<h2 class="mb-4">Settings</h2>
<div class="row g-4">
<div class="col-lg-7"><div class="card p-4"><h5 class="mb-3"><i class="bi bi-tv me-2"></i>Slideshow</h5>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="form" value="slideshow">
    <div class="row g-3"><div class="col-sm-6"><label class="form-label">Seconds per photo</label><input class="form-control" type="number" name="slideshow_duration" min="2" max="120" value="<?= (int)$s['slideshow_duration'] ?>" required></div>
    <div class="col-sm-6"><label class="form-label">TV refresh check (seconds)</label><input class="form-control" type="number" name="poll_interval" min="3" max="120" value="<?= (int)$s['poll_interval'] ?>" required></div></div>
    <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" role="switch" name="slideshow_enabled" id="en" <?= $s['slideshow_enabled'] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="en">Slideshow enabled</label></div>
    <div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" role="switch" name="auto_approve" id="aa" <?= $s['auto_approve'] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="aa">Auto-approve new photos (off = admin must approve each one)</label></div>
    <button class="btn btn-brand mt-4">Save settings</button>
  </form></div></div>
<div class="col-lg-5"><div class="card p-4"><h5 class="mb-3"><i class="bi bi-key me-2"></i>Change password</h5>
  <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="form" value="password">
    <div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" required></div>
    <div class="mb-3"><label class="form-label">New password (min 8)</label><input class="form-control" type="password" name="new_password" minlength="8" required></div>
    <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="confirm_password" minlength="8" required></div>
    <button class="btn btn-dark">Change password</button>
  </form></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
