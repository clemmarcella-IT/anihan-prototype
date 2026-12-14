<div class="page-wrap">
  <div class="portal-hero hero-agworker">
    <div class="hero-badge">Agri-Worker Distribution Monitor</div>
    <h1>Pickup Monitor &bull; <?= esc($user['barangay_name']) ?></h1>
    <p>Tracking customer pickup orders for farmers in your assigned barangay.</p>
  </div>

  <?php
  $activeCount = count(array_filter($allMyOrders, fn ($o) => in_array($o['order_status'], ['pending', 'accepted'], true)));
  $completedCount = count(array_filter($allMyOrders, fn ($o) => $o['order_status'] === 'completed'));
  $totalVal = array_reduce($allMyOrders, fn ($s, $o) => $s + (! in_array($o['order_status'], ['rejected', 'cancelled'], true) ? (float) $o['total_amount'] : 0), 0.0);
  ?>

  <div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Barangay Orders</div><div class="stat-value"><?= count($allMyOrders) ?></div></div>
    <div class="stat-card"><div class="stat-label">Active Pickups</div><div class="stat-value" style="color:var(--green)"><?= $activeCount ?></div></div>
    <div class="stat-card"><div class="stat-label">Completed</div><div class="stat-value"><?= $completedCount ?></div></div>
    <div class="stat-card"><div class="stat-label">Farmer Earnings</div><div class="stat-value" style="font-size:21px;color:var(--green)"><?= format_php($totalVal) ?></div></div>
  </div>

  <form method="get" action="<?= site_url('ag-worker/orders') ?>" class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('ag-worker/orders?status=all&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'all' ? 'active' : '' ?>">All</a>
      <a href="<?= site_url('ag-worker/orders?status=pending&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'pending' ? 'active' : '' ?>">Pending Decision</a>
      <a href="<?= site_url('ag-worker/orders?status=accepted&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'accepted' ? 'active' : '' ?>">Accepted</a>
      <a href="<?= site_url('ag-worker/orders?status=completed&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'completed' ? 'active' : '' ?>">Completed</a>
    </div>
    <input type="hidden" name="status" value="<?= esc($statusFilter) ?>">
    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search order, farmer, customer...">
      <button type="submit" class="btn btn-sm btn-primary">Search</button>
    </div>
  </form>

  <div class="panel">
    <div class="panel-head">
      <h2>Assigned Barangay Pickup Orders (<span data-live-search-count><?= count($orders) ?></span>)</h2>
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
              <th>Amount</th>
              <th>Status &amp; Progress</th>
              <th>Agri-Worker Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($orders)): ?>
              <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--muted)">No orders found for low-literacy farmers in your assigned barangay.</td></tr>
            <?php else: ?>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td data-label="Order / Pickup">
                    <strong class="order-id">#<?= esc($o['order_code']) ?></strong>
                    <div style="font-size:12px;font-weight:700">Pickup: <?= esc($o['preferred_pickup_date']) ?></div>
                  </td>
                  <td data-label="Product"><strong><?= esc($o['product_name']) ?></strong> (<?= (int) $o['quantity_ordered'] ?> <?= esc($o['unit_label']) ?>)</td>
                  <td data-label="Farmer">
                    <strong><?= esc($o['farmer_name']) ?></strong>
                    <a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', (string) $o['farmer_phone'])) ?>" style="display:block;color:var(--green);font-size:12px;font-weight:700"><?= esc($o['farmer_phone']) ?></a>
                  </td>
                  <td data-label="Customer"><strong><?= esc($o['supplier_name']) ?></strong><small style="display:block;color:var(--muted)"><?= esc($o['supplier_phone']) ?></small></td>
                  <td data-label="Total"><strong style="color:var(--green)"><?= format_php((float) $o['total_amount']) ?></strong></td>
                  <td data-label="Progress" class="no-label-flex">
                    <span class="status-pill status-<?= esc($o['order_status'] === 'accepted' ? 'active' : $o['order_status']) ?>"><?= esc(ucfirst($o['order_status'])) ?></span>
                    <?php if (in_array($o['order_status'], ['pending', 'accepted', 'completed'], true)): ?>
                      <div style="min-width:210px;margin-top:8px"><?= view('partials/order_stepper', ['order' => $o]) ?></div>
                    <?php endif; ?>
                  </td>
                  <td data-label="Agri-Worker Action">
                    <?php if ($o['order_status'] === 'pending'): ?>
                      <div style="margin-bottom:8px;padding:8px;border-radius:7px;background:#fff3cd;color:#7a4b00;font-size:11px;font-weight:700">Contact the farmer before accepting this order.</div>
                      <form method="post" action="<?= site_url('ag-worker/orders/accept/' . (int) $o['id']) ?>" onsubmit="return confirm('Contact the farmer before accepting this order. Have you contacted them?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-primary">Accept Order</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($o['order_status'] === 'pending'): ?>
                      <form method="post" action="<?= site_url('ag-worker/orders/reject/' . (int) $o['id']) ?>" style="margin-top:6px" onsubmit="return confirm('Reject this order and restore the reserved stock?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Reject Order</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
