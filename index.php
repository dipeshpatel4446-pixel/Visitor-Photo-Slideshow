<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Welcome';
include __DIR__ . '/includes/header.php';
?>
<section class="hero text-center mb-5">
  <h1 class="display-4 mb-3">Share your moment on the big screen</h1>
  <p class="lead mb-4">Upload your photos and watch them appear on our TV slideshow in seconds.</p>
  <a href="<?= url('upload.php') ?>" class="btn btn-light btn-lg me-2"><i class="bi bi-cloud-arrow-up me-2"></i>Upload Photos</a>
  <a href="<?= url('slideshow.php') ?>" target="_blank" class="btn btn-outline-light btn-lg"><i class="bi bi-tv me-2"></i>Open TV Slideshow</a>
</section>
<div class="row g-4 text-center">
  <?php foreach ([['person-vcard', '1. Tell us who you are', 'Enter your name and email. If you have visited before, we recognise you by your email.'],
                  ['images', '2. Choose photos', 'Up to 10 photos (JPG, PNG or WEBP, 5 MB each). Preview them before sending.'],
                  ['tv', '3. See them on TV', 'Your photos, and any from earlier visits, play on the display with your name.']] as [$i, $t, $d]): ?>
  <div class="col-md-4"><div class="card hover-lift h-100 p-4"><div class="step-icon mx-auto mb-3"><i class="bi bi-<?= $i ?>"></i></div><h5><?= $t ?></h5><p class="text-muted mb-0"><?= $d ?></p></div></div>
  <?php endforeach; ?>
</div>
<p class="text-center text-muted mt-4 small"><i class="bi bi-shield-check me-1"></i>Your photos are shown publicly only with your consent and can be removed by the organisers on request.</p>
<?php include __DIR__ . '/includes/footer.php'; ?>
