<?php
// Public JSON feed for the TV page: only approved + consented photos.
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
try {
    $s = get_settings();
    $out = ['ok' => true, 'enabled' => $s['slideshow_enabled'] === '1',
            'duration' => max(2, (int)$s['slideshow_duration']), 'poll' => max(3, (int)$s['poll_interval']), 'photos' => []];
    if ($out['enabled']) {
        $rows = db()->query("SELECT p.id, p.filename, v.name FROM photos p JOIN visitors v ON v.id = p.visitor_id
                             WHERE p.status = 'approved' AND p.consent = 1 AND v.consent_given = 1 ORDER BY p.id ASC LIMIT 500")->fetchAll();
        foreach ($rows as $r) $out['photos'][] = ['id' => (int)$r['id'], 'url' => photo_url($r['filename']), 'name' => $r['name']];
    }
    json_out($out);
} catch (Throwable $ex) {
    error_log('slideshow error: ' . $ex->getMessage());
    json_out(['ok' => false, 'error' => 'Server error.'], 500);
}
