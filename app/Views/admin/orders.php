<div class="page-wrap">
  <div class="portal-hero hero-admin">
    <div class="hero-badge">Regional Logistics Oversight</div>
    <h1>Municipal Customer Pickup Monitor</h1>
    <p>View and supervise customer pickup transactions for every barangay or select a specific barangay.</p>
    <div class="quick-actions">
      <button type="button" class="btn-pdf" onclick="exportAdminOrdersPDF()">&#128196; Export PDF</button>
    </div>
  </div>

  <?php
  $activeCount = count(array_filter($allOrders, fn ($o) => in_array($o['order_status'], ['pending', 'accepted'], true)));
  $completedCount = count(array_filter($allOrders, fn ($o) => $o['order_status'] === 'completed'));
  $totalVal = array_reduce($allOrders, fn ($s, $o) => $s + (! in_array($o['order_status'], ['rejected', 'cancelled'], true) ? (float) $o['total_amount'] : 0), 0.0);
  ?>

  <div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Total Orders<?= $selectedBarangay ? ' — ' . esc($selectedBarangay['barangay_name']) : '' ?></div><div class="stat-value"><?= count($allOrders) ?></div></div>
    <div class="stat-card"><div class="stat-label">Active Pickups</div><div class="stat-value" style="color:var(--green)"><?= $activeCount ?></div></div>
    <div class="stat-card"><div class="stat-label">Completed</div><div class="stat-value"><?= $completedCount ?></div></div>
    <div class="stat-card"><div class="stat-label">Economic Turnover</div><div class="stat-value" style="font-size:21px;color:var(--green)"><?= format_php($totalVal) ?></div></div>
  </div>

  <form method="get" action="<?= site_url('admin/orders') ?>" class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('admin/orders?status=all&barangay_id=' . $barangayId . '&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'all' ? 'active' : '' ?>">All</a>
      <a href="<?= site_url('admin/orders?status=pending&barangay_id=' . $barangayId . '&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'pending' ? 'active' : '' ?>">Pending</a>
      <a href="<?= site_url('admin/orders?status=accepted&barangay_id=' . $barangayId . '&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'accepted' ? 'active' : '' ?>">Accepted</a>
      <a href="<?= site_url('admin/orders?status=completed&barangay_id=' . $barangayId . '&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'completed' ? 'active' : '' ?>">Completed</a>
      <a href="<?= site_url('admin/orders?status=rejected&barangay_id=' . $barangayId . '&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'rejected' ? 'active' : '' ?>">Rejected</a>
    </div>
    <input type="hidden" name="status" value="<?= esc($statusFilter) ?>">
    <div class="barangay-filter">
      <svg class="barangay-filter-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
      <select name="barangay_id" aria-label="Filter by barangay">
        <option value="0" <?= $barangayId === 0 ? 'selected' : '' ?>>All Barangays</option>
        <?php foreach ($barangays as $barangay): ?>
          <option value="<?= (int) $barangay['id'] ?>" <?= $barangayId === (int) $barangay['id'] ? 'selected' : '' ?>>
            <?= esc($barangay['barangay_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <svg class="barangay-filter-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </div>
    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search order #, farmer, customer...">
      <button type="submit" class="btn btn-sm btn-primary">Apply</button>
    </div>
  </form>

  <div class="panel">
    <div class="panel-head">
      <h2><?= $selectedBarangay ? esc($selectedBarangay['barangay_name']) . ' Pickup Orders' : 'Municipal Orders' ?> (<span data-live-search-count><?= count($orders) ?></span>)</h2>
      <span class="badge badge-pickup">Customer Pickup Only</span>
    </div>
    <div class="panel-body" style="padding:0">
      <div class="table-wrap">
        <table class="data-table mobile-cards-table">
          <thead>
            <tr>
              <th>Order &amp; Pickup Date</th>
              <th>Product</th>
              <th>Farmer</th>
              <th>Customer</th>
              <th>Total</th>
              <th>Status &amp; Progress</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($orders)): ?>
              <tr><td colspan="6" style="text-align:center;color:var(--muted)">No pickup transactions<?= $selectedBarangay ? ' for ' . esc($selectedBarangay['barangay_name']) : '' ?> match the selected filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td data-label="Order / Pickup">
                  <strong class="order-id">#<?= esc($o['order_code']) ?></strong>
                  <div style="font-size:12px;font-weight:700">Pickup: <?= esc($o['preferred_pickup_date']) ?></div>
                </td>
                <td data-label="Product"><strong><?= esc($o['product_name']) ?></strong> (<?= (int) $o['quantity_ordered'] ?> <?= esc($o['unit_label']) ?>)</td>
                <td data-label="Farmer"><strong><?= esc($o['farmer_name']) ?></strong><small style="display:block;color:var(--muted)"><?= esc($o['barangay_name']) ?></small></td>
                <td data-label="Customer"><strong><?= esc($o['supplier_name']) ?></strong><small style="display:block;color:var(--muted)"><?= esc($o['supplier_phone']) ?></small></td>
                <td data-label="Total"><strong style="color:var(--green)"><?= format_php((float) $o['total_amount']) ?></strong></td>
                <td data-label="Progress" class="no-label-flex">
                  <span class="status-pill status-<?= esc($o['order_status'] === 'accepted' ? 'active' : $o['order_status']) ?>"><?= esc(ucfirst($o['order_status'])) ?></span>
                  <?php if (in_array($o['order_status'], ['pending', 'accepted', 'completed'], true)): ?>
                    <div style="min-width:210px;margin-top:8px"><?= view('partials/order_stepper', ['order' => $o]) ?></div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
  function exportAdminOrdersPDF() {
    var rows = <?= json_encode(array_map(fn ($o) => [
        $o['order_code'],
        $o['product_name'],
        $o['farmer_name'],
        $o['supplier_name'],
        $o['quantity_ordered'] . ' ' . $o['unit_label'],
        'PHP ' . number_format((float) $o['total_amount'], 2),
        $o['preferred_pickup_date'],
        ucfirst($o['order_status']),
    ], $orders)) ?>;
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFillColor(12, 40, 21);
    doc.rect(0, 0, 297, 20, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(13);
    doc.text('A.N.I.H.A.N. — Municipal Customer Pickup Orders', 14, 13);
    doc.autoTable({ startY: 25, head: [['Order #', 'Product', 'Farmer', 'Customer', 'Qty', 'Total', 'Pickup Date', 'Status']], body: rows, headStyles: { fillColor: [12, 40, 21] } });
    doc.save('ANIHAN_Municipal_Orders.pdf');
  }
</script>
