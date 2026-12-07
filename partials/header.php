<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Data Mahasiswa') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f4f6fa; }
    .table td, .table th { white-space: nowrap; vertical-align: middle; }
    .stat { font-size: 1.4rem; font-weight: 700; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand navbar-dark bg-primary mb-3">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">🎓 Data Mahasiswa</a>
    <div class="navbar-nav">
      <a class="nav-link" href="index.php">Data</a>
      <a class="nav-link" href="form.php">+ Tambah</a>
      <a class="nav-link" href="indexing.php">Indexing</a>
    </div>
  </div>
</nav>
<main class="container pb-5">
<?php if ($f = flash()): ?>
  <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show">
    <?= e($f['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
