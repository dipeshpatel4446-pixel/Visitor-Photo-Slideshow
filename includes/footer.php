</main>
<footer class="text-center text-muted small py-4">&copy; <?= date('Y') ?> Visitor Photo Slideshow &middot; Assignment 1</footer>
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastBox"></div>
<div class="modal fade" id="confirmModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Please confirm</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body" id="confirmText"></div>
  <div class="modal-footer"><button class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" id="confirmOk">Yes, continue</button></div>
</div></div></div>
<script src="<?= url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?php foreach (($extraScripts ?? []) as $s): ?><script src="<?= url($s) ?>"></script><?php endforeach; ?>
<script>
<?php foreach (take_flash() as $f): ?>toast(<?= json_encode($f['msg']) ?>, <?= json_encode($f['type']) ?>);
<?php endforeach; ?>
</script>
</body>
</html>
