<?php
// Usage: set $pageTitle (and optionally $admin = true) before including.
$pageTitle = $pageTitle ?? 'Visitor Photo Slideshow';
$admin = $admin ?? false;
$current = basename($_SERVER['SCRIPT_NAME']);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(base_url()) ?>">
<title><?= e($pageTitle) ?> | Visitor Photo Slideshow</title>
<link rel="stylesheet" href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= url('assets/vendor/icons/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="<?= $admin ? 'admin-body' : '' ?>">
<nav class="navbar navbar-expand-lg navbar-dark app-nav sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= url($admin ? 'admin/dashboard.php' : 'index.php') ?>"><i class="bi bi-camera-reels-fill me-2"></i>PhotoWall</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
      <?php
      $links = $admin
        ? ['dashboard.php' => ['Dashboard', 'speedometer2'], 'visitors.php' => ['Visitors', 'people'], 'photos.php' => ['Photos', 'images'], 'settings.php' => ['Settings', 'gear']]
        : [];
      foreach ($links as $file => [$label, $icon]): ?>
        <li class="nav-item"><a class="nav-link <?= $current === $file ? 'active' : '' ?>" href="<?= url('admin/' . $file) ?>"><i class="bi bi-<?= $icon ?> me-1"></i><?= $label ?></a></li>
      <?php endforeach; ?>
      <?php if (!$admin): ?>
        <li class="nav-item"><a class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="<?= url('index.php') ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $current === 'upload.php' ? 'active' : '' ?>" href="<?= url('upload.php') ?>">Upload Photos</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= url('slideshow.php') ?>" target="_blank">TV Slideshow</a></li>
      <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
      <?php if ($admin): ?>
        <li class="nav-item"><a class="nav-link" href="<?= url('slideshow.php') ?>" target="_blank"><i class="bi bi-tv me-1"></i>Open TV</a></li>
        <li class="nav-item"><form method="post" action="<?= url('admin/logout.php') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-outline-light btn-sm ms-lg-2"><i class="bi bi-box-arrow-right me-1"></i>Logout</button></form></li>
      <?php else: ?>
        <li class="nav-item"><a class="nav-link" href="<?= url('admin/login.php') ?>"><i class="bi bi-shield-lock me-1"></i>Admin</a></li>
      <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
