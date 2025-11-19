<?php
/**
 * Partial: customer/partials/tabbar.php
 * Usage:
 *   echo view('customer/partials/tabbar', ['active' => 'home']);
 * Valid keys: home, menu, order, rewards, profile
 */
helper('url');

$uri    = service('uri');
$active = $active ?? null;

// Robust auto-detect from URL if not provided (expects /app/{page})
if (!$active && $uri) {
    $seg1 = strtolower($uri->getSegment(1) ?? '');
    $seg2 = strtolower($uri->getSegment(2) ?? '');
    if ($seg1 === 'app') {
        // Map common paths to tab keys
        $alias = [
            'home'    => 'home',
            'menu'    => 'menu',
            'cart'    => 'order',   // cart highlights the "Order" tab
            'order'   => 'order',
            'orders'  => 'order',
            'reward'  => 'rewards',
            'rewards' => 'rewards',
            'profile' => 'profile',
        ];
        if (isset($alias[$seg2])) $active = $alias[$seg2];
    }
}

$tabs = [
  ['key'=>'home',    'href'=>site_url('app/home'),   'icon'=>'bi-house-door', 'label'=>'Home'],
  ['key'=>'menu',    'href'=>site_url('app/menu'),   'icon'=>'bi-card-list',  'label'=>'Menu'],
  ['key'=>'order',   'href'=>site_url('app/orders'), 'icon'=>'bi-bag',        'label'=>'Order'],
  ['key'=>'rewards', 'href'=>site_url('app/rewards'),'icon'=>'bi-stars',      'label'=>'Rewards'],
  ['key'=>'profile', 'href'=>site_url('app/profile'),'icon'=>'bi-person',     'label'=>'Profile'],
];
?>
<nav class="tabbar" aria-label="Bottom navigation">
  <?php foreach ($tabs as $t): ?>
    <a class="tabbar__item<?= ($active === $t['key']) ? ' is-active' : '' ?>"
       href="<?= esc($t['href']) ?>">
      <i class="bi <?= esc($t['icon']) ?>" aria-hidden="true"></i>
      <span><?= esc($t['label']) ?></span>
    </a>
  <?php endforeach; ?>
</nav>
