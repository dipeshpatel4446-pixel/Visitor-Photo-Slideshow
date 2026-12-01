<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pdo = db();
$visitors = (int)$pdo->query('SELECT COUNT(*) FROM visitors')->fetchColumn();
$c = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) n FROM photos GROUP BY status') as $r) { $c[$r['status']] = (int)$r['n']; $c['total'] += (int)$r['n']; }
$recent = $pdo->query('SELECT p.*, v.name AS visitor_name FROM photos p JOIN visitors v ON v.id = p.visitor_id ORDER BY p.id DESC LIMIT 8')->fetchAll();
$s = get_settings();
$cards = [['Visitors', $visitors, 'people', '#6d4aff'], ['Total photos', $c['total'], 'images', '#0d6efd'], ['Pending', $c['pending'], 'hourglass-split', '#f0ad00'],
          ['Approved', $c['approved'], 'check-circle', '#198754'], ['Rejected', $c['rejected'], 'x-circle', '#dc3545']];
$pageTitle = 'Dashboard'; $admin = true;
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h2 class="mb-0">Dashboard</h2>
  <span class="badge fs-6 bg-<?= $s['slideshow_enabled'] === '1' ? 'success' : 'secondary' ?>"><i class="bi bi-tv me-1"></i>Slideshow <?= $s['slideshow_enabled'] === '1' ? 'ON' : 'OFF' ?> &middot; <?= (int)$s['slideshow_duration'] ?>s per photo</span>
</div>
<div class="row g-3 mb-4">
<?php foreach ($cards as [$l, $n, $i, $col]): ?>
  <div class="col-6 col-lg"><div class="card stat-card hover-lift p-3"><div class="d-flex align-items-center gap-3">
    <div class="stat-icon" style="background:<?= $col ?>"><i class="bi bi-<?= $i ?>"></i></div>
    <div><div class="num"><?= $n ?></div><div class="text-muted small"><?= $l ?></div></div></div></div></div>
<?php endforeach; ?>
</div>
<?php if ($c['pending'] > 0): ?><div class="alert alert-warning"><?= $c['pending'] ?> photo(s) waiting for review. <a href="<?= url('admin/photos.php?status=pending') ?>" class="alert-link">Review now</a></div><?php endif; ?>
<h4 class="mb-3">Recent uploads</h4>
<?php if (!$recent): ?><div class="card p-4 text-muted text-center">No photos uploaded yet.</div><?php endif; ?>
<div class="row g-3"><?php foreach ($recent as $p) echo render_photo_card($p); ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
