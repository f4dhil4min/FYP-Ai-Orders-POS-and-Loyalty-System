<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Claims — <?= esc($voucher['name']) ?> (<code><?= esc($voucher['code']) ?></code>)</h3>
    </div>

    <div class="table-responsive">
      <table id="tbl" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:60px;">#</th>
            <th>User</th>
            <th>Claim Code</th>
            <th>Status</th>
            <th>Claimed At</th>
            <th>Used At</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td></td>
              <td>
                <div><?= esc($r['user_name'] ?? ('User #'.$r['user_id'])) ?></div>
                <div class="text-muted small"><?= esc($r['user_email'] ?? '') ?></div>
              </td>
              <td><code><?= esc($r['claim_code']) ?></code></td>
              <td><?= esc($r['status']) ?></td>
              <td><?= esc($r['created_at'] ?? '-') ?></td>
              <td><?= esc($r['used_at'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function(){
  const t = $('#tbl').DataTable({
    pageLength: 10,
    order: [[4,'desc']],
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>"
  });
  const renumber = ()=>{ const info=t.page.info(); t.column(0,{page:'current'}).nodes().forEach((c,i)=>c.innerHTML=info.start+i+1); };
  t.on('draw.dt order.dt search.dt', renumber); renumber();
});
</script>

<?= $this->include('layouts/footer') ?>
