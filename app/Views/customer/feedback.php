<!-- app/Views/customer/feedback.php -->
<?php

helper(['url','form']);

$eligible = is_array($eligible ?? null) ? $eligible : [];
$list     = is_array($list ?? null) ? $list : [];
$csrfName = csrf_token();
$csrfHash = csrf_hash();

function _fb_imgurl(?string $p): string {
  if (!$p) return '';
  if (preg_match('~^(https?:)?//~i', $p)) return $p;
  return base_url($p);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Feedback</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Use the shared customer theme -->
<link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<header class="c-hero">
  <div class="c-hero__inner">
    <button type="button" class="c-back" onclick="history.back()" aria-label="Back">
      <i class="bi bi-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Support</div>
      <h1 class="c-hero__h1">Feedback</h1>
    </div>
    <span class="c-right" aria-hidden="true"></span>
  </div>
</header>

<main class="page" style="padding-bottom:calc(var(--tabbar-height) + 18px)">
  <?php if (session()->getFlashdata('success')): ?>
    <div class="flash ok"><?= esc(session()->getFlashdata('success')) ?></div>
  <?php elseif (session()->getFlashdata('error')): ?>
    <div class="flash err"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- Leave a review -->
  <section class="pf-card" style="margin-top:12px;">
    <h2 class="sec-title" style="margin:0 0 12px;">Leave a review</h2>

    <?php if (count($eligible) === 0): ?>
      <div style="text-align:center; color:var(--muted); padding:12px;">
        <div style="font-size:28px; margin-bottom:8px;"><i class="bi bi-emoji-smile" aria-hidden="true"></i></div>
        <div>No eligible orders yet.</div>
        <small>Reviews are available after your order is marked ready/completed.</small>
      </div>
    <?php else: ?>
      <form method="post"
            action="<?= site_url('app/feedback/save') ?>"
            enctype="multipart/form-data"
            class="fb-form">
        <input type="hidden" name="<?= esc($csrfName) ?>" value="<?= esc($csrfHash) ?>">

        <label class="fi" style="display:flex; flex-direction:column; gap:6px; margin-bottom:10px;">
          <span class="k" style="font-weight:700;">Order</span>
          <select name="order_id" required
                  style="border:1px solid var(--line); border-radius:12px; padding:10px 12px;">
            <option value="">Select an order…</option>
            <?php foreach ($eligible as $o): ?>
              <?php
                $created = !empty($o['created_at']) ? date('d M Y, h:i A', strtotime((string)$o['created_at'])) : '';
                $total   = number_format((float)($o['total_rm'] ?? 0), 2);
              ?>
              <option value="<?= (int)$o['id'] ?>">
                <?= esc($o['order_no'] ?? 'ORD') ?> — RM <?= $total ?><?= $created ? ' ('.esc($created).')' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="fi" style="display:flex; flex-direction:column; gap:6px; margin-bottom:10px;">
          <span class="k" style="font-weight:700;">Rating</span>
          <input type="hidden" name="rating" id="ratingVal" value="5">
          <div id="starBox"
               class="stars"
               role="radiogroup"
               aria-label="Rating out of 5"
               style="display:flex; gap:8px;">
            <?php for ($i=1; $i<=5; $i++): ?>
              <button type="button"
                      class="star"
                      role="radio"
                      aria-checked="<?= $i===5 ? 'true':'false' ?>"
                      data-v="<?= $i ?>"
                      style="border:0; background:transparent; cursor:pointer; font-size:22px; line-height:1;">
                <i class="bi <?= $i<=5 ? 'bi-star-fill' : 'bi-star' ?>" aria-hidden="true"></i>
                <span class="visually-hidden"><?= $i ?> star</span>
              </button>
            <?php endfor; ?>
          </div>
        </label>

        <label class="fi" style="display:flex; flex-direction:column; gap:6px; margin-bottom:10px;">
          <span class="k" style="font-weight:700;">Comment <small class="muted">(optional)</small></span>
          <textarea name="comment" rows="4" maxlength="1000"
                    placeholder="Tell us what you liked or what we should improve…"
                    style="border:1px solid var(--line); border-radius:12px; padding:10px 12px;"></textarea>
        </label>

        <label class="fi" style="display:flex; flex-direction:column; gap:6px; margin-bottom:10px;">
          <span class="k" style="font-weight:700;">Photo
            <small class="muted">(optional, JPG/PNG/WEBP, ≤ 3MB)</small>
          </span>
          <input type="file" name="image" id="fbImage" accept="image/*"
                 style="border:1px solid var(--line); border-radius:12px; padding:10px 12px; background:#fff;">
          <div id="imgPreview"
               style="display:none; margin-top:8px; border:1px solid var(--line); border-radius:12px; overflow:hidden;">
            <img alt="Selected photo preview" style="display:block; width:100%; max-height:280px; object-fit:contain;">
          </div>
        </label>

        <div class="actions" style="display:flex; justify-content:flex-end; gap:10px;">
          <button class="btn btn-red" type="submit">
            <i class="bi bi-send" aria-hidden="true"></i> Submit Feedback
          </button>
        </div>
      </form>
    <?php endif; ?>
  </section>

  <!-- My feedback list -->
  <section class="pf-card" style="margin-top:12px;">
    <h2 class="sec-title" style="margin:0 0 12px;">My feedback</h2>
    <?php if (count($list) === 0): ?>
      <div style="color:var(--muted); display:flex; align-items:center; gap:8px;">
        <i class="bi bi-chat-left" aria-hidden="true"></i> No feedback yet.
      </div>
    <?php else: ?>
      <div class="fb-list" style="display:flex; flex-direction:column; gap:12px;">
        <?php foreach ($list as $row): ?>
          <?php
            $rating = (int)($row['rating'] ?? 0);
            $created= !empty($row['created_at']) ? date('d M Y, h:i A', strtotime((string)$row['created_at'])) : '';
            $photo  = _fb_imgurl($row['image_path'] ?? null);
          ?>
          <article class="fb-item" style="border:1px solid var(--line); border-radius:14px; padding:12px; background:#fff;">
            <div class="top" style="display:flex; gap:12px; align-items:flex-start;">
              <div class="stars readonly" data-v="<?= $rating ?>" aria-label="Your rating: <?= $rating ?> out of 5" style="min-width:110px;">
                <?php for ($i=1; $i<=5; $i++): ?>
                  <i class="bi <?= $i <= $rating ? 'bi-star-fill' : 'bi-star' ?>" aria-hidden="true"></i>
                <?php endfor; ?>
              </div>
              <div class="meta" style="min-width:0;">
                <div class="ord" style="font-weight:800;"><?= esc($row['order_no'] ?? '—') ?></div>
                <div class="sub" style="color:var(--muted); font-size:var(--fs-12);">
                  <?= esc($row['branch_name'] ?? '—') ?><?= $created ? ' • '.esc($created) : '' ?>
                </div>
              </div>
            </div>

            <?php if (!empty($row['comment'])): ?>
              <p class="comment" style="margin:10px 0 0;"><?= esc($row['comment']) ?></p>
            <?php endif; ?>

            <?php if ($photo): ?>
              <div class="photo" style="margin-top:10px; border-radius:12px; overflow:hidden; border:1px solid var(--line);">
                <img src="<?= esc($photo) ?>" alt="Feedback photo" style="width:100%; display:block; max-height:360px; object-fit:cover;">
              </div>
            <?php endif; ?>

            <?php if (!empty($row['admin_reply'])): ?>
              <div class="reply" style="display:flex; gap:10px; align-items:flex-start; margin-top:10px; background:#f9f9ff; border:1px solid #e9e9ff; padding:10px 12px; border-radius:12px;">
                <i class="bi bi-reply-fill" aria-hidden="true"></i>
                <div>
                  <div class="r-h" style="font-weight:800;">Store reply</div>
                  <div class="r-b"><?= esc($row['admin_reply']) ?></div>
                </div>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<!-- Bottom Tabs -->
<?= view('customer/partials/tabbar', ['active' => 'profile']) ?>

<script>
(function(){
  // ----- Rating control (click + keyboard) -----
  const box = document.getElementById('starBox');
  const hidden = document.getElementById('ratingVal');

  function paint(n){
    if (!box) return;
    const stars = box.querySelectorAll('.star');
    stars.forEach(btn=>{
      const v = +btn.dataset.v;
      const i = btn.querySelector('i');
      const on = v <= n;
      btn.classList.toggle('on', on);
      btn.setAttribute('aria-checked', v === n ? 'true' : 'false');
      if (i){
        i.classList.toggle('bi-star-fill', on);
        i.classList.toggle('bi-star', !on);
      }
    });
  }

  if (box && hidden){
    let cur = +hidden.value || 5;
    paint(cur);

    box.querySelectorAll('.star').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        cur = +btn.dataset.v || 5;
        hidden.value = cur;
        paint(cur);
      });
      btn.addEventListener('keydown', (e)=>{
        if (!['ArrowLeft','ArrowRight','Home','End',' ','Enter'].includes(e.key)) return;
        e.preventDefault();
        if (e.key === 'ArrowLeft') cur = Math.max(1, cur-1);
        if (e.key === 'ArrowRight') cur = Math.min(5, cur+1);
        if (e.key === 'Home') cur = 1;
        if (e.key === 'End') cur = 5;
        if (e.key === ' ' || e.key === 'Enter') cur = +btn.dataset.v || cur;
        hidden.value = cur;
        paint(cur);
      });
    });
  }

  // ----- Image preview + client validation -----
  const input = document.getElementById('fbImage');
  const previewWrap = document.getElementById('imgPreview');
  const previewImg = previewWrap?.querySelector('img');

  function clearPreview(){
    if (previewWrap){ previewWrap.style.display='none'; }
    if (previewImg){ previewImg.removeAttribute('src'); }
  }

  input?.addEventListener('change', ()=>{
    const f = input.files?.[0];
    if (!f){ clearPreview(); return; }

    const validType = /^image\/(jpeg|png|webp)$/i.test(f.type);
    const validSize = f.size <= 3 * 1024 * 1024;

    if (!validType){ alert('Please upload JPG/PNG/WEBP.'); input.value=''; clearPreview(); return; }
    if (!validSize){ alert('Image is larger than 3MB.'); input.value=''; clearPreview(); return; }

    const url = URL.createObjectURL(f);
    if (previewImg){
      previewImg.src = url;
      previewWrap.style.display = 'block';
    }
  });
})();
</script>
</body>
</html>
