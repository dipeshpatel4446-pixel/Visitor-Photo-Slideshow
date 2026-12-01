<?php
require_once __DIR__ . '/includes/functions.php';
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="base-url" content="<?= e(base_url()) ?>"><title>TV Slideshow | Visitor Photo Slideshow</title>
<link rel="stylesheet" href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= url('assets/vendor/icons/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"></head>
<body class="tv">
<div class="tv-stage">
  <div class="tv-layer" id="layerA"><div class="bg"></div><img alt=""></div>
  <div class="tv-layer" id="layerB"><div class="bg"></div><img alt=""></div>
  <div class="tv-caption" id="caption" style="opacity:0"></div>
</div>
<div class="tv-welcome" id="welcome" style="display:flex">
  <i class="bi bi-camera-reels-fill" style="font-size:5rem"></i>
  <h1>Welcome!</h1><p>Share your photos and see them on this screen.</p>
  <p>Visit <span class="url"><?= e(full_url('upload.php')) ?></span></p>
</div>
<div class="tv-welcome" id="paused"><i class="bi bi-pause-circle" style="font-size:5rem"></i><h1>Slideshow paused</h1><p>Please check back soon.</p></div>
<button class="btn btn-light tv-btn" id="fsBtn" title="Full screen"><i class="bi bi-arrows-fullscreen"></i></button>
<script src="<?= url('assets/js/slideshow.js') ?>"></script>
</body></html>
