<?php
/**
 * Partial: customer/partials/store_list.php
 * Input: $stores = [
 *   ['id'=>1,'name'=>'…','phone'=>'…','address'=>'…','city'=>'…','state'=>'…',
 *    'postcode'=>'…','lat'=>..., 'lng'=>..., 'distance_km'=>..., 'is_open'=>true,
 *    // optional:
 *    'image'=>'path-or-url']
 * ]
 */
declare(strict_types=1);

helper('url');

$stores = is_array($stores ?? null) ? $stores : [];

/** Format phone for tel: */
$tel = static function (?string $p): string {
    $p = trim((string)$p);
    return preg_replace('~[^0-9+]+~', '', $p);
};

/** Build select URL with alias fallback */
$selectHref = static function (int $id): string {
    if ($id <= 0) return '';
    try {
        return site_url(route_to('app.pickup.select', $id));
    } catch (\Throwable $e) {
        return site_url('app/pickup-store/select/' . $id);
    }
};

/** Build absolute or base_url for images */
$imgurl = static function (?string $path): string {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('~^(https?:)?//~i', $path)) return $path;
    return base_url($path);
};
?>

<?php if (empty($stores)): ?>
  <div class="pf-card store-empty">No stores found. Try a different search or tap <strong>Near me</strong>.</div>

<?php else: ?>
  <?php foreach ($stores as $s):
    $id    = (int)($s['id'] ?? 0);
    $name  = trim((string)($s['name'] ?? 'Store'));
    $phone = trim((string)($s['phone'] ?? ''));
    $addr  = trim((string)($s['address'] ?? ''));
    $city  = trim((string)($s['city'] ?? ''));
    $state = trim((string)($s['state'] ?? ''));
    $post  = trim((string)($s['postcode'] ?? ''));
    $full  = trim(implode(', ', array_filter([$addr, $city, $state, $post])));

    $distK   = isset($s['distance_km']) && $s['distance_km'] !== '' ? (float)$s['distance_km'] : null;
    $hasOpen = array_key_exists('is_open', $s);
    $isOpen  = $hasOpen ? (bool)$s['is_open'] : null;

    $lat   = isset($s['lat']) ? (string)$s['lat'] : null;
    $lng   = isset($s['lng']) ? (string)$s['lng'] : null;
    $mapQuery = $lat !== null && $lng !== null && $lat !== '' && $lng !== ''
      ? $lat . ',' . $lng
      : trim($name . ' ' . $full);
    $mapUrl = 'https://www.google.com/maps?q=' . rawurlencode($mapQuery);

    $logo    = trim((string)($s['image'] ?? ($s['logo'] ?? '')));
    $logoUrl = $imgurl($logo);

    $href = $selectHref($id);
  ?>
  <article class="store-card">
    <!-- Left: icon/logo -->
    <?php if ($logoUrl !== ''): ?>
      <div class="store-thumb">
        <img src="<?= esc($logoUrl) ?>" alt="<?= esc($name) ?>"
             onerror="this.remove();">
      </div>
    <?php else: ?>
      <div class="store-ic store-ic--gold" aria-hidden="true">
        <i class="bi bi-shop"></i>
      </div>
    <?php endif; ?>

    <!-- Middle: meta -->
    <div class="store-meta">
      <div class="store-name" title="<?= esc($name) ?>">
        <?= esc($name) ?>
        <?php if ($hasOpen): ?>
          <span class="store-status <?= $isOpen ? 'is-open' : 'is-closed' ?>">
            <span class="store-status__dot" aria-hidden="true"></span>
            <span class="store-status__text"><?= $isOpen ? 'Open now' : 'Closed' ?></span>
          </span>
        <?php endif; ?>
        <?php if ($distK !== null): ?>
          <span class="store-dist" aria-label="Distance">• <?= number_format($distK, 1) ?> km</span>
        <?php endif; ?>
      </div>

      <?php if ($full): ?>
        <div class="store-addr"><?= esc($full) ?></div>
      <?php endif; ?>

      <div class="store-links">
        <?php if ($phone): ?>
          <a class="store-link" href="tel:<?= esc($tel($phone)) ?>" aria-label="Call store">
            <i class="bi bi-telephone" aria-hidden="true"></i> <?= esc($phone) ?>
          </a>
        <?php endif; ?>
        <a class="store-link" href="<?= esc($mapUrl) ?>" target="_blank" rel="noopener" aria-label="Open in Maps">
          <i class="bi bi-geo-alt" aria-hidden="true"></i> Map
        </a>
      </div>
    </div>

    <!-- Right: actions -->
    <div class="store-actions store-actions--v">
      <?php if ($href): ?>
        <a href="<?= $href ?>"
           class="btn btn-red store-select"
           data-store-id="<?= $id ?>"
           data-store-name="<?= esc($name, 'attr') ?>"
           aria-label="Use <?= esc($name, 'attr') ?> as pickup store">
          Use this store
        </a>
      <?php else: ?>
        <button class="btn btn-red" disabled aria-disabled="true">Use this store</button>
      <?php endif; ?>

      <?php if ($distK !== null): ?>
        <div class="store-dist"><?= number_format($distK,1) ?> km</div>
      <?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
