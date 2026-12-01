<?php
require_once __DIR__ . '/../includes/auth.php';
if (is_admin()) redirect('admin/dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $locked = ($_SESSION['fails'] ?? 0) >= 5 && time() < ($_SESSION['lock_until'] ?? 0);
    if (!csrf_valid()) $error = 'Security token expired. Please try again.';
    elseif ($locked) $error = 'Too many failed attempts. Wait 30 seconds and try again.';
    elseif (admin_login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''))) {
        unset($_SESSION['fails'], $_SESSION['lock_until']);
        redirect('admin/dashboard.php');
    } else {
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 30; $_SESSION['fails'] = 5; }
        usleep(400000);   // slows down password guessing
        $error = 'Incorrect username or password.';
    }
}
$pageTitle = 'Admin Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="card login-card p-4 p-md-5">
  <div class="text-center mb-4"><div class="step-icon mx-auto mb-3"><i class="bi bi-shield-lock"></i></div><h3>Admin login</h3></div>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" required autofocus></div>
    <div class="mb-4"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
    <button class="btn btn-brand w-100">Log in</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
