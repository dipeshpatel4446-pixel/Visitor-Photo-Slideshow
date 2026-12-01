<?php
// Admin-only JSON actions: approve, reject, delete (photo), delete_visitor.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only.'], 405);
    require_admin(true);
    if (!csrf_valid()) json_out(['ok' => false, 'error' => 'Security token expired. Reload the page.'], 419);

    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) json_out(['ok' => false, 'error' => 'Invalid id.'], 422);
    $pdo = db();

    switch ($action) {
        case 'approve':
        case 'reject':
            $status = $action === 'approve' ? 'approved' : 'rejected';
            $st = $pdo->prepare('UPDATE photos SET status = ?, reviewed_at = NOW() WHERE id = ?');
            $st->execute([$status, $id]);
            json_out(['ok' => true, 'status' => $status, 'message' => 'Photo ' . $status . '.']);
        case 'delete':
            $st = $pdo->prepare('SELECT filename FROM photos WHERE id = ?');
            $st->execute([$id]);
            $p = $st->fetch();
            if (!$p) json_out(['ok' => false, 'error' => 'Photo not found.'], 404);
            $pdo->prepare('DELETE FROM photos WHERE id = ?')->execute([$id]);
            delete_photo_file($p['filename']);
            json_out(['ok' => true, 'message' => 'Photo deleted.']);
        case 'delete_visitor':
            $st = $pdo->prepare('SELECT filename FROM photos WHERE visitor_id = ?');
            $st->execute([$id]);
            $names = $st->fetchAll(PDO::FETCH_COLUMN);
            $del = $pdo->prepare('DELETE FROM visitors WHERE id = ?');   // photos rows go via ON DELETE CASCADE
            $del->execute([$id]);
            if ($del->rowCount() === 0) json_out(['ok' => false, 'error' => 'Visitor not found.'], 404);
            foreach ($names as $n) delete_photo_file($n);
            json_out(['ok' => true, 'message' => 'Visitor and all their photos deleted.']);
        default:
            json_out(['ok' => false, 'error' => 'Unknown action.'], 422);
    }
} catch (Throwable $ex) {
    error_log('photo-actions error: ' . $ex->getMessage());
    json_out(['ok' => false, 'error' => 'Server error.'], 500);
}
