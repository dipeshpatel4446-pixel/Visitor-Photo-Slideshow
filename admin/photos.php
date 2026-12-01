<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pdo = db();
$status = $_GET['status'] ?? 'all';
if (!in_array($status, ['all', 'pending', 'approved', 'rejected'], true)) $status = 'all';
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 24;
$where = $status === 'all' ? '' : 'WHERE p.status = ?'; $args = $status === 'all' ? [] : [$status];
$st = $pdo->prepare("SELECT COUNT(*) FROM photos p $where"); $st->execute($args); $total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$st = $pdo->prepare("SELECT p.*, v.name AS visitor_name FROM photos p JOIN visitors v ON v.id = p.visitor_id $where ORDER BY p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args); $photos = $st->fetchAll();
$pageTitle = 'Photos'; $admin = true;
include __DIR__ . '/../includes/header.php';
?>
<h2 class="mb-3">Photos <small class="text-muted fs-6">(<?= $total ?>)</small></h2>
<ul class="nav nav-pills mb-4">
  <?php foreach (['all', 'pending', 'approved', 'rejected'] as $s): ?>
  <li class="nav-item"><a class="nav-link <?= $s === $status ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a></li>
  <?php endforeach; ?>
</ul>
<?php if (!$photos): ?><div class="card p-4 text-center text-muted">No photos in this view.</div><?php endif; ?>
<div class="row g-3"><?php foreach ($photos as $p) echo render_photo_card($p); ?></div>
<?php if ($pages > 1): ?><nav class="mt-4"><ul class="pagination justify-content-center">
  <?php for ($i = 1; $i <= $pages; $i++): ?><li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?status=<?= e($status) ?>&page=<?= $i ?>"><?= $i ?></a></li><?php endfor; ?>
</ul></nav><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
