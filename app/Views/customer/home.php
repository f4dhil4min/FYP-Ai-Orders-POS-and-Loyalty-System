<?php
declare(strict_types=1);
helper(['url']);

// ---------- Inputs ----------
$name         = trim((string) (session('user_name') ?? 'Friend'));
$balance      = (float)($balance ?? 0);
$points       = (int)($points  ?? 0);
$banners      = is_array($banners ?? null) ? $banners : [];
$bestSellers  = is_array($bestSellers ?? null) ? $bestSellers : []; // [{name,image,price?}]
$profileImage = (string)($profileImage ?? session('user.profile_image') ?? '');

// Optional feeds (safe if empty)
$ads      = is_array($ads      ?? null) ? $ads      : []; // [{title,img,href}]
$vouchers = is_array($vouchers ?? null) ? $vouchers : []; // [{code,name,points_cost?,href?,expires_at?}]
$news     = is_array($news     ?? null) ? $news     : []; // [{title,blurb,href,date?}]

// ---------- Helpers ----------
function _is_abs_url($path){ return (bool)preg_match('~^(https?:)?//~i', (string)$path); }
function _imgurl($path){
  $path = trim((string)$path);
  if ($path === '') return '';
  if (_is_abs_url($path)) return $path;
  if (str_starts_with($path, 'public/storage/uploads/profiles/')) return base_url($path);
  return base_url('public/storage/uploads/profiles/'.$path);
}

// ---------- Greeting (MY time) ----------
$tz   = new DateTimeZone('Asia/Kuala_Lumpur');
$hour = (int)(new DateTime('now', $tz))->format('G');
$greet = ($hour >= 5 && $hour <= 11) ? 'Good Morning'
       : (($hour >= 12 && $hour <= 17) ? 'Good Afternoon'
       : (($hour >= 18 && $hour <= 21) ? 'Good Evening' : 'Hello'));

$avatarUrl = _imgurl($profileImage);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order | Home</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- bump version to invalidate cache after CSS update -->
  <link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css?v=3') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

  <!-- Header -->
  <header class="c-hero c-hero--tall c-hero--has-right">
    <div class="c-hero__inner hero-inner">
      <div class="c-hero__title">
        <div class="greet"><?= esc($greet) ?>,</div>
        <div class="who"><?= esc(mb_strtolower($name)) ?></div>
      </div>
      <a class="c-right" href="<?= site_url('app/profile') ?>" aria-label="Open profile">
        <?php if ($avatarUrl !== ''): ?>
          <img src="<?= esc($avatarUrl) ?>" alt="Your profile photo"
               onerror="this.remove();this.parentElement?.insertAdjacentHTML('beforeend','<i class=&quot;bi bi-person&quot; aria-hidden=&quot;true&quot;></i>');">
        <?php else: ?>
          <i class="bi bi-person" aria-hidden="true"></i>
        <?php endif; ?>
      </a>
    </div>
  </header>

  <!-- Page -->
  <main class="page">

    <!-- Wallet & Points -->
    <section class="stats" aria-label="Wallet and points">
      <a class="stat" href="<?= site_url('app/topup') ?>">
        <div class="stat-icon pink"><i class="bi bi-wallet2"></i></div>
        <div class="stat-meta"><div class="k">Balance (RM)</div><div class="v"><?= number_format($balance, 2) ?></div></div>
      </a>
      <a class="stat" href="<?= site_url('app/rewards') ?>">
        <div class="stat-icon gold"><i class="bi bi-star"></i></div>
        <div class="stat-meta"><div class="k">Ai-Points (PTS)</div><div class="v"><?= number_format($points) ?></div></div>
      </a>
    </section>

    <!-- Quick Actions (icon grid) -->
    <section class="action-grid" aria-label="Quick actions">
      <a class="act" href="<?= site_url('app/orders') ?>"><i class="bi bi-bag-check"></i><span>Order</span></a>
      <a class="act" href="<?= site_url('app/menu') ?>"><i class="bi bi-cup-straw"></i><span>Menu</span></a>
      <a class="act" href="<?= site_url('app/rewards') ?>"><i class="bi bi-gift"></i><span>Rewards</span></a>
      <a class="act" href="<?= site_url('app/orders') ?>"><i class="bi bi-receipt"></i><span>My Orders</span></a>
      <a class="act" href="<?= site_url('app/pickup-store') ?>"><i class="bi bi-geo-alt"></i><span>Stores</span></a>
    </section>

    <!-- Top hero banners (exactly 2 slides) -->
    <?php
      $slides = array_values(array_slice($banners, 0, 2));
      if (count($slides) < 2) {
        $fallbacks = [
          [
            'title'       => 'Welcome to Ai-Order',
            'subtitle'    => 'Order ahead. Skip the queue.',
            'cta_text'    => 'Order Now',
            'cta_url'     => site_url('app/pickup-store'),
            'image_path'  => 'assets/img/ad-1.png',
            'size'        => 'tall',
          ],
          [
            'title'       => 'Top up & earn points',
            'subtitle'    => 'RM1 = 1 pt. Redeem vouchers.',
            'cta_text'    => 'Top Up',
            'cta_url'     => site_url('app/topup'),
            'image_path'  => 'assets/img/ad-2.png',
            'size'        => 'compact',
          ],
        ];
        while (count($slides) < 2) { $slides[] = $fallbacks[count($slides)]; }
      }
    ?>
    <section class="promo" id="promo" aria-label="Promotions">
      <?php foreach ($slides as $i => $b): ?>
        <?php
          $title    = trim((string)($b['title'] ?? ''));
          $subtitle = trim((string)($b['subtitle'] ?? ''));
          $ctaText  = trim((string)($b['cta_text'] ?? ($b['button_text'] ?? '')));
          $ctaUrl   = trim((string)($b['cta_url']  ?? ($b['button_url'] ?? '')));
          $img      = trim((string)($b['image_path'] ?? ''));
          $imgUrl   = _is_abs_url($img) ? $img : ($img ? base_url($img) : '');
          // accept: compact | tall | xs | lg | wide (CSS supports all)
          $sizeKey   = strtolower((string)($b['size'] ?? ''));
          $sizeClass = in_array($sizeKey, ['compact','tall','xs','lg','wide'], true) ? ' promo-card--'.$sizeKey : '';
        ?>
        <div class="promo-card<?= $sizeClass ?> <?= $i===0 ? '' : 'hidden' ?>" data-idx="<?= $i ?>">
          <div class="promo-copy">
            <?php if ($title !== ''): ?><div class="promo-title"><?= esc($title) ?></div><?php endif; ?>
            <?php if ($subtitle !== ''): ?><div class="promo-blurb"><?= esc($subtitle) ?></div><?php endif; ?>
            <?php if ($ctaText !== '' && $ctaUrl !== ''): ?>
              <a class="btn-cta" href="<?= esc($ctaUrl) ?>"><?= esc($ctaText) ?></a>
            <?php endif; ?>
          </div>
          <?php if ($imgUrl): ?>
            <img class="promo-img" src="<?= esc($imgUrl) ?>" alt="<?= esc($title ?: 'Promotion') ?>"
                 loading="lazy" decoding="async" onerror="this.style.display='none'">
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <!-- Dots (always 2) -->
      <div class="dots" id="promoDots" role="tablist" aria-label="Promotion slides">
        <?php for ($i=0; $i<2; $i++): ?>
          <button class="dot <?= $i===0 ? 'active':'' ?>" data-i="<?= $i ?>" role="tab" aria-selected="<?= $i===0 ? 'true':'false' ?>">
            <span class="visually-hidden">Slide <?= $i+1 ?></span>
          </button>
        <?php endfor; ?>
      </div>
    </section>

    <!-- Mini Ad Rail (horizontal scroll) -->
    <section class="h-scroll" aria-label="Deals and ads">
      <?php if (!empty($ads)): ?>
        <?php foreach ($ads as $a): ?>
          <?php
            $t    = trim((string)($a['title'] ?? ''));
            $img  = trim((string)($a['img'] ?? ''));
            $href = trim((string)($a['href'] ?? site_url('app/menu')));
            $u    = _is_abs_url($img) ? $img : ($img ? base_url($img) : '');
          ?>
          <a class="chip-card" href="<?= esc($href) ?>">
            <?php if ($u): ?><img src="<?= esc($u) ?>" alt="" loading="lazy"><?php endif; ?>
            <div class="ti"><?= esc($t) ?></div>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <a class="chip-card" href="<?= site_url('app/menu') ?>"><img src="<?= base_url('assets/img/ad-1.png') ?>" alt=""><div class="ti">Buy 1 Free 1 (Today)</div></a>
        <a class="chip-card" href="<?= site_url('app/rewards') ?>"><img src="<?= base_url('assets/img/ad-2.png') ?>" alt=""><div class="ti">Double Points Weekend</div></a>
        <a class="chip-card" href="<?= site_url('app/vouchers') ?>"><img src="<?= base_url('assets/img/ad-3.png') ?>" alt=""><div class="ti">RM5 Off Vouchers</div></a>
      <?php endif; ?>
    </section>

    <!-- Top Sale / Best Sellers -->
    <?php if (!empty($bestSellers)): ?>
      <div class="sec-title">Top sale this week</div>
      <div class="best-grid">
        <?php foreach ($bestSellers as $item): ?>
          <?php
            $t     = trim((string)($item['name'] ?? ''));
            $img   = trim((string)($item['image'] ?? ''));
            $price = isset($item['price']) ? (float)$item['price'] : null;
            $u     = _is_abs_url($img) ? $img : ($img ? base_url($img) : '');
          ?>
          <a class="best-item" href="<?= site_url('app/menu') ?>">
            <div class="pic" style="background-image:url('<?= esc($u) ?>')"></div>
            <div class="t" title="<?= esc($t) ?>"><?= esc($t) ?></div>
            <?php if ($price !== null): ?>
              <div class="t-sub">RM <?= number_format($price,2) ?></div>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Vouchers For You -->
    <section class="voucher-rail" aria-label="Vouchers for you">
      <div class="sec-title">For you</div>
      <div class="voucher-list--chips">
        <?php if (!empty($vouchers)): ?>
          <?php foreach ($vouchers as $v): ?>
            <?php
              $name = trim((string)($v['name'] ?? 'Voucher'));
              $code = trim((string)($v['code'] ?? ''));
              $cost = isset($v['points_cost']) ? (int)$v['points_cost'] : null;
              $href = trim((string)($v['href'] ?? site_url('app/rewards')));
              $exp  = trim((string)($v['expires_at'] ?? ''));
            ?>
            <a class="voucher-chip" href="<?= esc($href) ?>" title="<?= esc($name) ?>">
              <i class="bi bi-ticket-perforated"></i>
              <div class="vc-body">
                <div class="vc-name"><?= esc($name) ?><?= $code ? ' · '.esc($code) : '' ?></div>
                <div class="vc-sub"><?= $cost ? esc($cost.' pts') : 'Limited time' ?><?= $exp ? ' · '.esc(date('d M', strtotime($exp))) : '' ?></div>
              </div>
              <i class="bi bi-chevron-right vc-arr"></i>
            </a>
          <?php endforeach; ?>
        <?php else: ?>
          <a class="voucher-chip" href="<?= site_url('app/rewards') ?>">
            <i class="bi bi-emoji-smile"></i>
            <div class="vc-body">
              <div class="vc-name">No vouchers yet</div>
              <div class="vc-sub">Check Rewards to claim freebies</div>
            </div>
            <i class="bi bi-chevron-right vc-arr"></i>
          </a>
        <?php endif; ?>
      </div>
    </section>

    <!-- News & Updates -->
    <?php if (!empty($news)): ?>
      <div class="sec-title">News & updates</div>
      <div class="news-list">
        <?php foreach ($news as $n): ?>
          <?php
            $t = trim((string)($n['title'] ?? 'Update'));
            $b = trim((string)($n['blurb'] ?? ''));
            $h = trim((string)($n['href'] ?? site_url('app/news')));
            $d = !empty($n['date']) ? date('d M Y', strtotime($n['date'])) : '';
          ?>
          <a class="news-card" href="<?= esc($h) ?>">
            <div class="news-meta">
              <div class="news-title"><?= esc($t) ?></div>
              <?php if ($b): ?><div class="news-blurb"><?= esc($b) ?></div><?php endif; ?>
              <?php if ($d): ?><div class="news-date"><?= esc($d) ?></div><?php endif; ?>
            </div>
            <i class="bi bi-chevron-right news-arr"></i>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Order Now CTA -->
    <a class="order-cta" href="<?= site_url('app/pickup-store') ?>" aria-label="Order now">
      <div class="ic"><i class="bi bi-receipt"></i></div>
      <div class="txt"><div class="l1">Ready when you are.</div><div class="l2">Tap to order now!</div></div>
      <i class="bi bi-chevron-right arr"></i>
    </a>

    <div style="height:74px"></div>
  </main>

  <?= view('customer/partials/tabbar', ['active' => 'home']) ?>

  <!-- Banner switcher (auto-rotate + tap/swipe) -->
  <script>
  (function(){
    const wrap  = document.getElementById('promo');
    if(!wrap) return;
    const dots  = wrap.querySelector('#promoDots');
    const cards = Array.from(wrap.querySelectorAll('.promo-card'));
    if(cards.length === 0) return;

    let active = 0, timer = null;

    const show = (i) => {
      cards.forEach((c,idx)=>c.classList.toggle('hidden', idx!==i));
      dots.querySelectorAll('.dot').forEach((d,idx)=>{
        d.classList.toggle('active', idx===i);
        d.setAttribute('aria-selected', idx===i ? 'true' : 'false');
      });
      active = i;
    };

    const next = () => show((active + 1) % cards.length);
    const prev = () => show((active - 1 + cards.length) % cards.length);

    const start = () => { if(!timer) timer = setInterval(next, 5000); };
    const stop  = () => { if(timer) { clearInterval(timer); timer = null; } };

    dots.addEventListener('click', e=>{
      const btn = e.target.closest('.dot'); if(!btn) return;
      stop(); const i = +btn.dataset.i; if (!Number.isNaN(i)) show(i); start();
    });

    // Simple swipe support
    let sx = 0, dx = 0;
    wrap.addEventListener('touchstart', e=>{ sx = e.touches[0].clientX; dx = 0; stop(); }, {passive:true});
    wrap.addEventListener('touchmove',  e=>{ dx = e.touches[0].clientX - sx; }, {passive:true});
    wrap.addEventListener('touchend',   ()=>{
      if (Math.abs(dx) > 40) { dx < 0 ? next() : prev(); }
      start();
    }, {passive:true});

    // Pause on pointer down (e.g., user taps)
    wrap.addEventListener('pointerdown', stop, {passive:true});
    wrap.addEventListener('pointerup',   start, {passive:true});

    show(0); start();
  })();
  </script>
</body>
</html>
