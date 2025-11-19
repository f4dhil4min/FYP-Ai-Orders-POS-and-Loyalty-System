<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<style>
  .btn-group .btn{min-width:100px}
  .filter-row .form-label{font-size:.9rem;color:#666}
</style>

<div class="main-content">
  <div class="container-fluid mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Order History (All Stores)</h3>
      <div class="d-flex gap-2">
        <a href="<?= site_url('admin/orders') ?>" class="btn btn-outline-secondary">
          <i class="bi bi-list-ul"></i> Active Orders
        </a>
      </div>
    </div>

    <?php
      // Safe defaults from controller
      $rows            = $rows ?? [];
      $from            = $from ?? '';
      $to              = $to ?? '';
      $branch_id       = (int)($branch_id ?? 0);
      $branches        = $branches ?? [];
      $status          = $status ?? '';
      $payment_status  = $payment_status ?? '';
      $method          = $method ?? '';
      $q               = $q ?? '';

      $statusOptions    = $statusOptions    ?? ['completed' => 'Completed', 'cancelled' => 'Cancelled'];
      $payStatusOptions = $payStatusOptions ?? ['paid'=>'paid','unpaid'=>'unpaid','pending'=>'pending','failed'=>'failed','refunded'=>'refunded','void'=>'void'];
      $methodOptions    = $methodOptions    ?? ['cash'=>'Cash','ewallet'=>'eWallet','toyyibpay'=>'ToyyibPay','card'=>'Card','online'=>'Online'];

      $badge = [
        'completed' => ['label'=>'Completed', 'class'=>'success'],
        'cancelled' => ['label'=>'Cancelled', 'class'=>'danger'],
      ];
    ?>

    <!-- Filters (same as branch, plus Branch selector) -->
    <form method="get" class="row g-2 align-items-end mb-2 filter-row" id="historyFilterForm">
      <div class="col-auto">
        <label class="form-label mb-1">From</label>
        <input type="date" name="from" value="<?= esc($from) ?>" class="form-control" required>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">To</label>
        <input type="date" name="to" value="<?= esc($to) ?>" class="form-control" required>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">Branch</label>
        <select name="branch_id" class="form-select">
          <option value="0">All</option>
          <?php foreach ($branches as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= $branch_id===(int)$b['id']?'selected':'' ?>>
              <?= esc($b['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select">
          <option value="">All</option>
          <?php foreach ($statusOptions as $val=>$label): ?>
            <option value="<?= esc($val) ?>" <?= $status===$val?'selected':'' ?>><?= esc($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">Payment Status</label>
        <select name="payment_status" class="form-select">
          <option value="">All</option>
          <?php foreach ($payStatusOptions as $val=>$label): ?>
            <option value="<?= esc($val) ?>" <?= $payment_status===$val?'selected':'' ?>><?= esc($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">Method</label>
        <select name="method" class="form-select">
          <option value="">All</option>
          <?php foreach ($methodOptions as $val=>$label): ?>
            <option value="<?= esc($val) ?>" <?= $method===$val?'selected':'' ?>><?= esc($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">Keyword</label>
        <input type="text" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Order no / customer / voucher / branch">
      </div>
      <div class="col-auto">
        <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Apply</button>
      </div>
      <div class="col-auto">
        <div class="btn-group">
          <button type="button" class="btn btn-outline-secondary btnQuick" data-range="today">Today</button>
          <button type="button" class="btn btn-outline-secondary btnQuick" data-range="7d">Last 7d</button>
          <button type="button" class="btn btn-outline-secondary btnQuick" data-range="30d">Last 30d</button>
        </div>
      </div>
    </form>

    <div class="table-responsive">
      <table id="tblHistory" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:80px;">#</th>
            <th>Order</th>
            <th>Customer</th>
            <th>Status</th>
            <th class="text-end">Total (RM)</th>
            <th>Payment Status</th>
            <th>Paid At</th>
            <th>Created</th>
            <th class="text-center" style="width:160px;">Details</th>
            <th class="text-center" style="width:200px;">Receipt</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
          $st = strtolower($r['status'] ?? '');
          $b  = $badge[$st] ?? ['label'=>ucfirst($st ?: '-'), 'class'=>'secondary'];

          $queue = trim(($r['queue_prefix'] ?? 'C') . (string)($r['queue_no'] ?? ''));
          $ps = strtolower($r['payment_status'] ?? '');
          $pclasses = ['paid'=>'success','unpaid'=>'secondary','failed'=>'danger','refunded'=>'warning','void'=>'dark','pending'=>'warning'];
          $pbadgeClass = $pclasses[$ps] ?? 'secondary';

          $voucherLabel = $r['voucher_name'] ?? ($r['voucher_code'] ?? '-');
          $discountRM   = isset($r['discount_rm']) ? (float)$r['discount_rm'] : 0.00;

          $pointsAwarded = isset($r['points_awarded']) ? (int)$r['points_awarded']
                            : (int)($r['pts_awarded_fallback'] ?? 0);
          $pointsSpent   = isset($r['points_spent'])   ? (int)$r['points_spent']
                            : (int)($r['pts_spent_fallback']   ?? 0);
          if ($st === 'cancelled') {
            $pointsAwarded = 0;
          }

          $pickupName  = $r['pickup_name']  ?? '';
          $pickupPhone = $r['pickup_phone'] ?? '';
          $note        = $r['note']         ?? '';

          $paidAt    = $r['paid_at']    ?? '-';
          $createdAt = $r['created_at'] ?? '-';
          $paidAtTs    = ($paidAt && $paidAt !== '-') ? (strtotime($paidAt) ?: 0) : 0;
          $createdAtTs = ($createdAt && $createdAt !== '-') ? (strtotime($createdAt) ?: 0) : 0;
          $totalStr    = number_format((float)($r['total_rm'] ?? 0), 2);
        ?>
          <tr data-id="<?= (int)$r['id'] ?>">
            <td><?= (int)$r['id'] ?></td>
            <td>
              <div class="fw-semibold">#<?= esc($r['order_no'] ?? '') ?></div>
              <div class="small text-muted">Queue: <?= esc($queue ?: '-') ?></div>
              <div class="small text-muted">Branch: <?= esc($r['branch_name'] ?? '-') ?></div>
            </td>
            <td><?= esc($r['customer_name'] ?? 'Walk-in') ?></td>
            <td><span class="badge bg-<?= $b['class'] ?>"><?= $b['label'] ?></span></td>
            <td class="text-end" data-order="<?= number_format((float)($r['total_rm'] ?? 0), 2, '.', '') ?>">
              <?= $totalStr ?>
            </td>
            <td><span class="badge bg-<?= $pbadgeClass ?>"><?= esc($r['payment_status'] ?? '-') ?></span></td>
            <td class="small text-muted" data-order="<?= $paidAtTs ?>"><?= esc($paidAt) ?></td>
            <td class="small text-muted" data-order="<?= $createdAtTs ?>"><?= esc($createdAt) ?></td>

            <!-- Details (identical dataset as branch) -->
            <td class="text-center">
              <button
                class="btn btn-outline-secondary btn-sm btnView"
                data-id="<?= (int)$r['id'] ?>"
                data-order-no="<?= esc($r['order_no'] ?? '', 'attr') ?>"
                data-queue="<?= esc($queue, 'attr') ?>"
                data-status="<?= esc($r['status'] ?? '-', 'attr') ?>"
                data-customer="<?= esc($r['customer_name'] ?? 'Walk-in', 'attr') ?>"
                data-total="<?= esc($totalStr, 'attr') ?>"
                data-payment="<?= esc($r['payment_status'] ?? '-', 'attr') ?>"
                data-method="<?= esc($r['payment_method'] ?? '-', 'attr') ?>"
                data-paid-at="<?= esc($paidAt, 'attr') ?>"
                data-created="<?= esc($createdAt, 'attr') ?>"
                data-branch="<?= esc($r['branch_name'] ?? '-', 'attr') ?>"
                data-source="<?= esc($r['source'] ?? '-', 'attr') ?>"

                data-voucher="<?= esc($voucherLabel, 'attr') ?>"
                data-discount="<?= esc(number_format($discountRM,2), 'attr') ?>"
                data-points-awarded="<?= (int)$pointsAwarded ?>"
                data-points-spent="<?= (int)$pointsSpent ?>"
                data-pickup-name="<?= esc($pickupName, 'attr') ?>"
                data-pickup-phone="<?= esc($pickupPhone, 'attr') ?>"
                data-note="<?= esc($note, 'attr') ?>"
              >
                <i class="bi bi-eye"></i> View
              </button>
            </td>

            <!-- Receipt -->
            <td class="text-center">
              <div class="btn-group btn-group-sm">
                <a class="btn btn-outline-dark" href="<?= site_url('admin/orders/print/kitchen/'.(int)$r['id']) ?>" target="_blank" rel="noopener">
                  <i class="bi bi-printer"></i> Kitchen
                </a>
                <a class="btn btn-outline-dark" href="<?= site_url('admin/orders/print/customer/'.(int)$r['id']) ?>" target="_blank" rel="noopener">
                  <i class="bi bi-printer"></i> Customer
                </a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Details Modal (identical to branch) -->
<div class="modal fade" id="orderDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-md">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Order Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <dl class="row mb-0">
          <dt class="col-5">Order No</dt><dd class="col-7" id="dOrderNo">-</dd>
          <dt class="col-5">Queue</dt><dd class="col-7" id="dQueue">-</dd>
          <dt class="col-5">Status</dt><dd class="col-7" id="dStatus">-</dd>
          <dt class="col-5">Customer</dt><dd class="col-7" id="dCustomer">-</dd>
          <dt class="col-5">Total</dt><dd class="col-7" id="dTotal">-</dd>
          <dt class="col-5">Payment</dt><dd class="col-7" id="dPayment">-</dd>
          <dt class="col-5">Method</dt><dd class="col-7" id="dMethod">-</dd>
          <dt class="col-5">Paid At</dt><dd class="col-7" id="dPaidAt">-</dd>
          <dt class="col-5">Created</dt><dd class="col-7" id="dCreated">-</dd>
          <dt class="col-5">Branch</dt><dd class="col-7" id="dBranch">-</dd>
          <dt class="col-5">Source</dt><dd class="col-7" id="dSource">-</dd>

          <hr class="mt-3 mb-2">

          <dt class="col-5">Voucher Used</dt><dd class="col-7" id="dVoucher">-</dd>
          <dt class="col-5">Discount (RM)</dt><dd class="col-7" id="dDiscount">-</dd>
          <dt class="col-5">Points Awarded</dt><dd class="col-7" id="dPointsAwarded">0</dd>
          <dt class="col-5">Points Spent</dt><dd class="col-7" id="dPointsSpent">0</dd>

          <hr class="mt-3 mb-2">

          <dt class="col-5">Pickup Name</dt><dd class="col-7" id="dPickupName">-</dd>
          <dt class="col-5">Pickup Phone</dt><dd class="col-7" id="dPickupPhone">-</dd>
          <dt class="col-5">Note</dt><dd class="col-7" id="dNote">-</dd>
        </dl>
      </div>
      <div class="modal-footer">
        <a class="btn btn-outline-dark" id="dPrintKitchen" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Kitchen</a>
        <a class="btn btn-outline-dark" id="dPrintCustomer" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Customer</a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- jQuery + DataTables + Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
(function(){
  function fmt(d){ return d.toISOString().slice(0,10); }
  function setRange(range){
    const to = new Date();
    let from = new Date();
    if(range==='today'){
      // same day
    } else if(range==='7d'){
      from.setDate(to.getDate() - 6);
    } else if(range==='30d'){
      from.setDate(to.getDate() - 29);
    }
    document.querySelector('input[name="from"]').value = fmt(from);
    document.querySelector('input[name="to"]').value   = fmt(to);
  }
  document.querySelectorAll('.btnQuick').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      setRange(btn.dataset.range);
      document.getElementById('historyFilterForm').submit();
    });
  });

  // DataTable (same structure as branch): Details (col 8) + Receipt (col 9)
  $('#tblHistory').DataTable({
    pageLength: 10,
    order: [[7,'desc']], // Created
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    columnDefs: [
      { targets: [8,9], orderable:false, searchable:false }
    ],
    language: { paginate: { previous: "‹", next: "›" } }
  });

  // Details modal (same dataset keys as branch)
  $('#tblHistory').on('click', '.btnView', function(){
    const id = $(this).closest('tr').data('id') || 0;
    const b  = $(this).data();

    $('#dOrderNo').text(b.orderNo || '-');
    $('#dQueue').text(b.queue || '-');
    $('#dStatus').text(b.status || '-');
    $('#dCustomer').text(b.customer || '-');
    $('#dTotal').text('RM ' + (b.total || '0.00'));
    $('#dPayment').text(b.payment || '-');
    $('#dMethod').text(b.method || '-');
    $('#dPaidAt').text(b.paidAt || '-');
    $('#dCreated').text(b.created || '-');
    $('#dBranch').text(b.branch || '-');
    $('#dSource').text(b.source || '-');

    $('#dVoucher').text(b.voucher || '-');
    $('#dDiscount').text(b.discount || '0.00');
    $('#dPointsAwarded').text((b.pointsAwarded ?? 0));
    $('#dPointsSpent').text((b.pointsSpent ?? 0));

    $('#dPickupName').text(b.pickupName || '-');
    $('#dPickupPhone').text(b.pickupPhone || '-');
    $('#dNote').text(b.note || '-');

    $('#dPrintKitchen').attr('href', '<?= site_url('admin/orders/print/kitchen') ?>/' + id);
    $('#dPrintCustomer').attr('href', '<?= site_url('admin/orders/print/customer') ?>/' + id);

    new bootstrap.Modal(document.getElementById('orderDetailModal')).show();
  });
})();
</script>

<?= $this->include('layouts/footer') ?>
