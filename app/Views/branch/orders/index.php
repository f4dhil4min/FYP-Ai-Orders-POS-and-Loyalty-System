<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<style>
  .filter-bar .search-box{min-width:260px}
  .filter-bar .filter-select{min-width:160px}
  .custom-select{position:relative;display:inline-block}
  .custom-select select{appearance:none;-webkit-appearance:none;-moz-appearance:none;padding-right:28px}
  .custom-select .chev{position:absolute;right:8px;top:50%;transform:translateY(-50%);pointer-events:none;fill:none;stroke:#666;stroke-width:2}
</style>

<div class="main-content">
  <div class="container-fluid mt-3 mb-4">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Active Orders</h3>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('branch/orders/history') ?>" class="btn btn-outline-dark">
          <i class="bi bi-clock-history"></i> History
        </a>
        <button id="btnRefresh" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
      </div>
    </div>

    <?php
    $rows  = $rows ?? [];
    $badge = $badge ?? [
      'pending'   => ['label'=>'Pending',   'class'=>'secondary'],
      'confirmed' => ['label'=>'Confirmed', 'class'=>'primary'],
      'preparing' => ['label'=>'Preparing', 'class'=>'warning'],
      'ready'     => ['label'=>'Ready',     'class'=>'info'],
      'completed' => ['label'=>'Completed', 'class'=>'success'],
      'cancelled' => ['label'=>'Cancelled', 'class'=>'danger'],
    ];
    ?>

    <!-- Filter Bar -->
    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box"
             placeholder="Search order (no, customer, queue)…">

      <select id="statusFilter" class="form-select form-select-sm filter-select">
        <option value="">All Status</option>
        <option>Pending</option>
        <option>Confirmed</option>
        <option>Preparing</option>
        <option>Ready</option>
      </select>

      <div class="ms-auto d-flex align-items-center gap-2">
        <label class="d-flex align-items-center gap-2 show-entries mb-0">
          <span class="text-muted small">Show</span>
          <div class="custom-select">
            <select id="pageSize" class="form-select form-select-sm">
              <option>10</option>
              <option>25</option>
              <option>50</option>
              <option>100</option>
            </select>
            <svg class="chev" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
              <path d="M7 10l5 5 5-5"></path>
            </svg>
          </div>
          <span class="text-muted small">entries</span>
        </label>
      </div>
    </div>

    <div class="table-responsive">
      <table id="tblOrders" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:60px;">#</th>
            <th>Order</th>
            <th>Customer</th>
            <th>Status</th>
            <th class="text-end">Total (RM)</th>
            <th>Created</th>
            <th class="text-center" style="width:160px;">Details</th>
            <th class="text-center" style="width:200px;">Receipt</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
          $st = strtolower($r['status']);
          $b  = $badge[$st] ?? ['label'=>ucfirst($st), 'class'=>'secondary'];
          $queue = trim(($r['queue_prefix'] ?? 'C') . (string)($r['queue_no'] ?? ''));
          $created = $r['created_at'] ?? '-';
          $createdTs = ($created && $created !== '-') ? (strtotime($created) ?: 0) : 0;
        ?>
          <tr data-id="<?= (int)$r['id'] ?>">
            <td></td>
            <td>
              <div class="fw-semibold">#<?= esc($r['order_no']) ?></div>
              <div class="small text-muted">Queue: <?= esc($queue ?: '-') ?></div>
              <div class="small text-muted">Branch: <?= esc($r['branch_name'] ?? '-') ?></div>
            </td>
            <td><?= esc($r['customer_name'] ?? 'Walk-in') ?></td>
            <td><span class="badge bg-<?= $b['class'] ?>"><?= $b['label'] ?></span></td>
            <td class="text-end" data-order="<?= number_format((float)$r['total_rm'], 2, '.', '') ?>">
              <?= number_format((float)$r['total_rm'],2) ?>
            </td>
            <td class="small text-muted" data-order="<?= $createdTs ?>">
              <?= esc($created) ?>
            </td>
            <td class="text-center">
              <button
                class="btn btn-outline-secondary btn-sm btnView"
                data-order-no="<?= esc('#'. ($r['order_no'] ?? ''), 'attr') ?>"
                data-queue="<?= esc($queue, 'attr') ?>"
                data-status="<?= esc($r['status'], 'attr') ?>"
                data-customer="<?= esc($r['customer_name'] ?? 'Walk-in', 'attr') ?>"
                data-total="<?= esc(number_format((float)$r['total_rm'],2), 'attr') ?>"
                data-payment="<?= esc($r['payment_status'] ?? '-', 'attr') ?>"
                data-method="<?= esc($r['payment_method'] ?? '-', 'attr') ?>"
                data-created="<?= esc($r['created_at'] ?? '-', 'attr') ?>"
                data-branch="<?= esc($r['branch_name'] ?? '-', 'attr') ?>"
                data-source="<?= esc($r['source'] ?? '-', 'attr') ?>"
              >
                <i class="bi bi-eye"></i> View
              </button>
            </td>
            <td class="text-center">
              <div class="btn-group btn-group-sm">
                <a class="btn btn-outline-dark" href="<?= site_url('branch/orders/print/kitchen/'.(int)$r['id']) ?>" target="_blank" rel="noopener">
                  <i class="bi bi-printer"></i> Kitchen
                </a>
                <a class="btn btn-outline-dark" href="<?= site_url('branch/orders/print/customer/'.(int)$r['id']) ?>" target="_blank" rel="noopener">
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

<!-- Details Modal -->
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
          <dt class="col-5">Created</dt><dd class="col-7" id="dCreated">-</dd>
          <dt class="col-5">Branch</dt><dd class="col-7" id="dBranch">-</dd>
          <dt class="col-5">Source</dt><dd class="col-7" id="dSource">-</dd>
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
$(function(){
  const initialPageLen = parseInt($('#pageSize').val(), 10) || 10;
  const table = $('#tblOrders').DataTable({
    pageLength: initialPageLen,
    ordering: true,
    order: [[5,'desc']], // Created
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { lengthMenu: "Show _MENU_ entries", paginate: { previous: "‹", next: "›" } },
    columnDefs: [
      { targets: [0,6,7], orderable:false, searchable:false } // #, Details, Receipt
    ]
  });

  const renumber = () => {
    const info = table.page.info();
    table.column(0, { search: 'applied', order: 'applied', page: 'current' })
         .nodes().each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  table.on('draw.dt order.dt search.dt', renumber);
  renumber();

  $('#customSearch').on('keyup', function(){ table.search(this.value).draw(); });
  $('#statusFilter').on('change', function(){
    const v = this.value;
    const pattern = v ? '^' + v + '$' : '';
    table.column(3).search(pattern, true, false).draw();
  });
  $('#pageSize').on('change', function(){ table.page.len(parseInt(this.value,10)).draw(); });

  $('#btnRefresh').on('click', function(){ location.reload(); });

  // Modal
  $('#tblOrders').on('click', '.btnView', function(){
    const trId = $(this).closest('tr').data('id') || 0;
    const b = $(this).data();
    $('#dOrderNo').text(b.orderNo || '-');
    $('#dQueue').text(b.queue || '-');
    $('#dStatus').text(b.status || '-');
    $('#dCustomer').text(b.customer || '-');
    $('#dTotal').text('RM ' + (b.total || '0.00'));
    $('#dPayment').text(b.payment || '-');
    $('#dMethod').text(b.method || '-');
    $('#dCreated').text(b.created || '-');
    $('#dBranch').text(b.branch || '-');
    $('#dSource').text(b.source || '-');

    $('#dPrintKitchen').attr('href', '<?= site_url('branch/orders/print/kitchen') ?>/' + trId);
    $('#dPrintCustomer').attr('href', '<?= site_url('branch/orders/print/customer') ?>/' + trId);

    if (window.bootstrap && bootstrap.Modal) {
      new bootstrap.Modal(document.getElementById('orderDetailModal')).show();
    }
  });
});
</script>

<?= $this->include('layouts/footer') ?>
