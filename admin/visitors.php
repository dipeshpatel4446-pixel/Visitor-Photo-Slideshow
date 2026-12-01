<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pdo = db();
$pageTitle = 'Visitors'; $admin = true;
$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {   // ---- single visitor detail ----
    $st = $pdo->prepare('SELECT * FROM visitors WHERE id = ?'); $st->execute([$id]); $v = $st->fetch();
    if (!$v) { flash('error', 'Visitor not found.'); redirect('admin/visitors.php'); }
    $st = $pdo->prepare('SELECT p.*, ? AS visitor_name FROM photos p WHERE p.visitor_id = ? ORDER BY p.id DESC'); $st->execute([$v['name'], $id]);
    $photos = $st->fetchAll();
    include __DIR__ . '/../includes/header.php'; ?>
    <a href="<?= url('admin/visitors.php') ?>" class="btn btn-sm btn-light mb-3"><i class="bi bi-arrow-left"></i> All visitors</a>
    <div class="card p-4 mb-4"><div class="d-flex justify-content-between flex-wrap gap-3">
      <div><h3 class="mb-1"><?= e($v['name']) ?></h3><div class="text-muted"><i class="bi bi-envelope me-1"></i><?= e($v['email']) ?></div>
        <div class="small mt-2">Registered: <?= e($v['created_at']) ?> &middot; Last visit: <?= e($v['last_visit_at']) ?><br>
        Consent: <?= $v['consent_given'] ? '<span class="badge bg-success">Given</span> ' . e($v['consent_at']) : '<span class="badge bg-danger">Not given</span>' ?></div></div>
      <div><button class="btn btn-outline-danger" data-delete-visitor="<?= (int)$v['id'] ?>" data-redirect="<?= e(url('admin/visitors.php')) ?>"><i class="bi bi-trash me-1"></i>Delete visitor</button></div>
    </div></div>
    <h5 class="mb-3"><?= count($photos) ?> photo(s)</h5>
    <div class="row g-3"><?php foreach ($photos as $p) echo render_photo_card($p, false); ?></div>
    <?php include __DIR__ . '/../includes/footer.php'; exit;
}

$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT v.*, COUNT(p.id) total, SUM(p.status='approved') approved, SUM(p.status='pending') pending, SUM(p.status='rejected') rejected
        FROM visitors v LEFT JOIN photos p ON p.visitor_id = v.id" . ($q !== '' ? ' WHERE v.name LIKE ? OR v.email LIKE ?' : '') . ' GROUP BY v.id ORDER BY v.id DESC LIMIT 200';
$st = $pdo->prepare($sql); $st->execute($q !== '' ? ["%$q%", "%$q%"] : []);
$rows = $st->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h2 class="mb-0">Visitors</h2>
  <form class="d-flex gap-2" method="get"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name or email"><button class="btn btn-brand"><i class="bi bi-search"></i></button></form>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
  <thead><tr><th>Name</th><th>Email</th><th class="text-center">Photos</th><th>Last visit</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
  <tr id="visitor-<?= (int)$r['id'] ?>"><td class="fw-semibold"><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td>
    <td class="text-center"><span class="badge bg-success"><?= (int)$r['approved'] ?></span> <span class="badge bg-warning text-dark"><?= (int)$r['pending'] ?></span> <span class="badge bg-danger"><?= (int)$r['rejected'] ?></span></td>
    <td class="small"><?= e($r['last_visit_at']) ?></td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= url('admin/visitors.php?id=' . (int)$r['id']) ?>"><i class="bi bi-eye"></i> View</a>
      <button class="btn btn-sm btn-outline-danger" data-delete-visitor="<?= (int)$r['id'] ?>"><i class="bi bi-trash"></i></button></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">No visitors found.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<p class="small text-muted mt-2">Badges: <span class="badge bg-success">approved</span> <span class="badge bg-warning text-dark">pending</span> <span class="badge bg-danger">rejected</span></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
