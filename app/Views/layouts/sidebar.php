<?php
  // Role + user info from session
  $role      = session('user.role') ?? session('role');
  $userName  = trim((string) (session('user.name') ?? session('user_name') ?? 'User'));
  $avatarRaw = (string) (
      session('user.avatar')
      ?? session('user.profile_image')
      ?? session('avatar')
      ?? session('profile_image')
      ?? ''
  );

  // Resolve avatar URL.
  // Expecting files under: public/storage/uploads/profiles
  // => URL should be /storage/uploads/profiles/XYZ
  $isAbsolute = preg_match('~^https?://~i', $avatarRaw);
  if ($avatarRaw !== '' && !$isAbsolute) {
    // If the path does not already start with "storage/", prepend it.
    $avatarPath = preg_match('~^storage/~', $avatarRaw)
      ? $avatarRaw
      : 'storage/uploads/profiles/' . ltrim($avatarRaw, '/');
    $avatarUrl = base_url($avatarPath);
  } else {
    $avatarUrl = $isAbsolute ? $avatarRaw : base_url('assets/img/avatar-default.png');
  }
?>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
  <div class="sidebar-header d-flex justify-content-between align-items-center mb-3">
    <!-- removed brand logo on purpose -->
    <div class="d-flex align-items-center gap-2">
      <img
        src="<?= esc($avatarUrl) ?>"
        alt="Profile"
        width="40" height="40"
        class="rounded-circle border"
        onerror="this.onerror=null;this.src='<?= base_url('assets/img/avatar-default.png') ?>';"
      >
      <div class="lh-sm">
        <div class="fw-semibold small"><?= esc($userName) ?></div>
        <?php if ($role): ?>
          <div class="text-muted small"><?= esc(ucfirst($role)) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <button class="btn btn-sm btn-outline-light text-white d-lg-none" id="closeSidebar">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <hr class="text-light opacity-25">

  <div class="sidebar-menu">
    <?php if ($role === 'administrator'): ?>

      <a href="<?= site_url('admin/dashboard') ?>" class="sb-item">
        <i class="bi bi-speedometer2 me-2"></i> Dashboard
      </a>

      <!-- Orders (All Stores) -->
      <a href="<?= site_url('admin/orders') ?>" class="sb-item">
        <i class="bi bi-receipt me-2"></i> Orders
      </a>
      <a href="<?= site_url('admin/orders/history') ?>" class="sb-item">
        <i class="bi bi-clock-history me-2"></i> Order History
      </a>
        <a href="<?= site_url('admin/reports/sales') ?>" class="sb-item">
        <i class="bi bi-graph-up-arrow me-2"></i> Sales Report
      </a>

      <hr class="text-light opacity-25">

      <!-- Content / Catalog -->
      <a href="<?= site_url('admin/banners') ?>" class="sb-item">
        <i class="bi bi-images me-2"></i> Banners
      </a>
      <a href="<?= site_url('admin/branches') ?>" class="sb-item">
        <i class="bi bi-shop me-2"></i> Branches
      </a>
      <a href="<?= site_url('admin/users') ?>" class="sb-item">
        <i class="bi bi-people me-2"></i> Users
      </a>
      <a href="<?= site_url('admin/memberships') ?>" class="sb-item">
        <i class="bi bi-person-badge me-2"></i> Memberships
      </a>
      <a href="<?= site_url('admin/vouchers') ?>" class="sb-item">
        <i class="bi bi-ticket-perforated me-2"></i> Vouchers
      </a>
      <a href="<?= site_url('admin/feedback') ?>" class="sb-item">
        <i class="bi bi-chat-dots me-2"></i> Feedback
      </a>
      <a href="<?= site_url('admin/menus') ?>" class="sb-item">
        <i class="bi bi-menu-button-wide me-2"></i> Menus
      </a>
      <a href="<?= site_url('admin/categories') ?>" class="sb-item">
        <i class="bi bi-tags me-2"></i> Categories
      </a>

      <hr class="text-light opacity-25">

      <!-- Wallet -->
      <a href="<?= site_url('admin/wallet/balances') ?>" class="sb-item">
        <i class="bi bi-wallet2 me-2"></i> Wallet Balances
      </a>
      <a href="<?= site_url('admin/wallet/transactions') ?>" class="sb-item">
        <i class="bi bi-journal-text me-2"></i> Wallet Transactions
      </a>

      <a href="<?= site_url('admin/payments') ?>" class="sb-item">
        <i class="bi bi-cash-stack me-2"></i> Payments History
      </a>

      <hr class="text-light opacity-25">

      <!-- Points -->
      <a href="<?= site_url('admin/points/policies') ?>" class="sb-item">
        <i class="bi bi-award me-2"></i> Points Policies
      </a>
      <a href="<?= site_url('admin/points/balances') ?>" class="sb-item">
        <i class="bi bi-coin me-2"></i> Point Balances
      </a>
      <a href="<?= site_url('admin/points/transactions') ?>" class="sb-item">
        <i class="bi bi-journal-text me-2"></i> Point Transactions
      </a>

      <?php elseif ($role === 'branch'): ?>
    <a href="<?= site_url('branch/dashboard') ?>" class="sb-item">
      <i class="bi bi-speedometer2 me-2"></i> Dashboard
    </a>
    <a href="<?= site_url('branch/staff') ?>" class="sb-item">
      <i class="bi bi-person-lines-fill me-2"></i> Staff
    </a>
    <a href="<?= site_url('branch/menus') ?>" class="sb-item">
      <i class="bi bi-menu-button-wide me-2"></i> Menus
    </a>
    <a href="<?= site_url('branch/orders') ?>" class="sb-item">
      <i class="bi bi-receipt me-2"></i> Orders
    </a>
    <a href="<?= site_url('branch/reports/sales') ?>" class="sb-item">
      <i class="bi bi-graph-up-arrow me-2"></i> Sales Report
    </a>
 


    <?php elseif ($role === 'counter'): ?>

      <a href="<?= site_url('counter/dashboard') ?>" class="sb-item">
        <i class="bi bi-speedometer2 me-2"></i> Dashboard
      </a>
      <a href="<?= site_url('counter/orders/create') ?>" class="sb-item">
        <i class="bi bi-cart-plus me-2"></i> New Order
      </a>
      <a href="<?= site_url('counter/orders') ?>" class="sb-item">
        <i class="bi bi-list-task me-2"></i> Active Orders
      </a>
      <a href="<?= site_url('counter/orders/history') ?>" class="sb-item">
        <i class="bi bi-clock-history me-2"></i> History
      </a>

      <hr class="text-light opacity-25">

    <?php elseif ($role === 'kitchen'): ?>

      <a href="<?= site_url('kitchen/dashboard') ?>" class="sb-item">
        <i class="bi bi-speedometer2 me-2"></i> Dashboard
      </a>
      <a href="<?= site_url('kitchen/orders') ?>" class="sb-item">
        <i class="bi bi-list-task me-2"></i> Active Orders
      </a>

    <?php endif; ?>
  </div>
</nav>

<!-- Dark Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
