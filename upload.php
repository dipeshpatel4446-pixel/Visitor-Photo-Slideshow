<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Upload Photos';
$extraScripts = ['assets/js/upload.js'];
include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
<div class="card p-4 p-md-5">
  <h2 class="mb-1"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Upload your photos</h2>
  <p class="text-muted">Already visited? Use the same email and we will add these to your earlier photos.</p>
  <form id="uploadForm" novalidate>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="name">Full name</label>
        <input class="form-control form-control-lg" id="name" name="name" required minlength="2" maxlength="100" autocomplete="name" placeholder="Jane Doe"></div>
      <div class="col-md-6"><label class="form-label" for="email">Email address</label>
        <input class="form-control form-control-lg" type="email" id="email" name="email" required maxlength="190" autocomplete="email" placeholder="jane@example.com"></div>
    </div>
    <label class="form-label mt-4">Photos</label>
    <div class="drop-zone" id="dropZone">
      <i class="bi bi-images fs-1 text-primary"></i>
      <p class="mb-1 fw-semibold">Click to choose photos or drag them here</p>
      <p class="small text-muted mb-0">JPG, PNG, WEBP &middot; max 5 MB each &middot; up to 10 photos</p>
      <input type="file" id="photoInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple hidden>
    </div>
    <div class="small text-muted mt-2 mb-2" id="fileCount">0 / 10 photos selected</div>
    <div class="preview-grid" id="previewGrid"></div>
    <div class="form-check mt-4 p-3 bg-light rounded-3 ps-5">
      <input class="form-check-input" type="checkbox" id="consent" name="consent" required>
      <label class="form-check-label" for="consent"><strong>I consent</strong> to my photos and my name being displayed publicly on the TV/computer slideshow. I confirm I have the right to share these photos and that people shown in them agree. I understand the organisers can remove them on request.</label>
    </div>
    <div class="progress mt-4 d-none" id="progressWrap" style="height:14px"><div class="progress-bar progress-bar-striped progress-bar-animated" id="progressBar" style="width:0%"></div></div>
    <button class="btn btn-brand btn-lg w-100 mt-4" id="submitBtn" type="submit"><i class="bi bi-cloud-arrow-up me-2"></i>Upload photos</button>
  </form>
  <div id="resultBox" class="mt-4 d-none"></div>
</div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
