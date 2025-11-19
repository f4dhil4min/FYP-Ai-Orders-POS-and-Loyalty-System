<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? 'Ai-Orders System') ?></title>

  <!-- 🔹 Core Frameworks -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

  <!-- 🔹 Unified Layout Styles -->
  <link href="<?= base_url('assets/css/navbar.css') ?>" rel="stylesheet">
</head>
<body>

<!-- 🔹 Top Navbar -->
<nav class="navbar fixed-top shadow-sm bg-white">
  <div class="container-fluid d-flex justify-content-between align-items-center px-3">

    <!-- Left: Brand + Sidebar Toggle -->
    <div class="d-flex align-items-center">
      <button class="toggle-btn me-3" id="sidebarToggle" title="Toggle Sidebar">
        <i class="bi bi-list fs-3"></i>
      </button>
      <img src="<?= base_url('assets/img/logo.png') ?>" width="40" height="40" class="rounded-circle me-2" alt="Ai-Orders Logo">
      <span class="fw-bold fs-5 d-none d-md-inline">Ai-Orders</span>
    </div>

    <!-- Right: User Info + Logout -->
    <div class="d-flex align-items-center">
      <a href="<?= site_url('logout') ?>" class="btn btn-sm btn-outline-danger" title="Logout">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>

  </div>
</nav>

<!-- Impersonation Banner -->
<?php if (session('impersonator_id')): ?>
  <div class="impersonate-banner d-flex justify-content-between align-items-center px-4 py-2">
    <div class="d-flex align-items-center">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      You are currently logged in as <strong><?= esc(session('user.email')) ?></strong>
    </div>
    <a href="<?= route_to('impersonation.return') ?>" class="btn btn-light btn-sm">
      <i class="bi bi-arrow-repeat me-1"></i> Return to Admin
    </a>
  </div>
<?php endif; ?>

<!-- Main Wrapper (Sidebar + Content) -->
<div class="d-flex">
