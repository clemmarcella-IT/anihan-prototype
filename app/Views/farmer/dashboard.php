<div class="page-wrap">
  <div class="portal-hero hero-farmer">
    <div class="hero-badge">Farmer &amp; Livestock Producer Portal</div>
    <h1>Mabuhay, <?= esc(explode(' ', $user['full_name'])[0]) ?>!</h1>
    <p><?= esc($user['farm_name'] ?: 'Farmstead') ?> &bull; <?= esc($user['barangay_name']) ?>, <?= esc($user['municipality_name']) ?> &mdash; List harvests with barangay pricing and manage Supplier Pickup orders.</p>
    <div class="quick-actions">
      <a href="<?= site_url('farmer/sell') ?>" class="btn" style="background:#f0c060;color:#332200;font-weight:800">+ Post Harvest / Livestock</a>
      <a href="<?= site_url('farmer/orders') ?>" class="btn">Incoming Orders (<?= (int) $pendingCount ?> Pending)</a>
      <a href="<?= site_url('farmer/shop') ?>" class="btn">Market Hub</a>
      <a href="<?= site_url('farmer/account') ?>" class="btn">Farm &amp; Weather</a>
    </div>
  </div>

  <!-- AGRI-WORKER ASSISTANCE BANNER -->
  <div style="background:linear-gradient(135deg,#fef7e6,#fff5db);border:2px solid #e5a01c;border-radius:14px;padding:16px 20px;margin-bottom:22px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px">
    <div style="display:flex;align-items:center;gap:14px">
      <img src="https://images.unsplash.com/photo-1607748862156-7c548e7e98f4?w=200&q=80" alt="Agri-Worker" style="width:58px;height:58px;border-radius:50%;object-fit:cover;border:3px solid #c9861a">
      <div>
        <span style="display:inline-flex;background:#c9861a;color:#fff;font-size:10px;font-weight:800;padding:2px 8px;border-radius:12px;margin-bottom:4px">BARANGAY AGRI-WORKER ASSISTANCE</span>
        <h2 style="font-size:16px;font-weight:800;color:#3a2002">Need help setting prices, weighing livestock, or encoding listings?</h2>
        <p style="font-size:12px;color:#6b4712">Contact Barangay Agri-Worker <strong>Enrique Dizon</strong> for barangay pricing &amp; Pass Code assistance.</p>
      </div>
    </div>
    <a href="tel:09193328819" style="background:#2e6f40;color:#fff;border-radius:10px;padding:10px 16px;font-size:15px;font-weight:800">&#128222; 0919-332-8819</a>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-label">Active Listings</div>
      <div class="stat-value"><?= (int) $activeCount ?></div>
      <div class="stat-sub">within selling period</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Pending Decision</div>
      <div class="stat-value" style="color:var(--gold)"><?= (int) $pendingCount ?></div>
      <div class="stat-sub">awaiting Accept / Reject</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Projected Sales</div>
      <div class="stat-value" style="font-size:21px;color:var(--green)"><?= format_php((float) $projectedSales) ?></div>
      <div class="stat-sub">Supplier Pickup orders</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Completed Pickups</div>
      <div class="stat-value"><?= (int) $completedCount ?></div>
      <div class="stat-sub">collected by suppliers</div>
    </div>
  </div>

  <?= view('partials/weather_widget', ['roleCode' => 'farmer', 'locationText' => $user['full_address'] ?? 'Isulan, Sultan Kudarat']) ?>

  <div class="two-col">
    <div class="panel">
      <div class="panel-head">
        <h2>My Harvest &amp; Livestock Listings</h2>
        <a href="<?= site_url('farmer/sell') ?>" class="btn btn-sm btn-primary">+ Manage Listings</a>
      </div>
      <div class="panel-body" style="padding:0">
        <?php if (empty($listings)): ?>
          <div style="padding:28px;text-align:center;color:var(--muted)">No listings yet. <a href="<?= site_url('farmer/sell') ?>" style="color:var(--green);font-weight:700">Create your first listing</a>.</div>
        <?php else: ?>
          <?php foreach (array_slice($listings, 0, 5) as $l): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:14px 18px;border-bottom:1px solid var(--border);flex-wrap:wrap">
              <img src="<?= esc($l['photo_url']) ?>" alt="<?= esc($l['product_name']) ?>" class="order-thumb">
              <div style="flex:1;min-width:170px">
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                  <strong style="font-size:14px"><?= esc($l['product_name']) ?></strong>
                  <span class="cat-tag cat-<?= esc($l['product_type']) ?>"><?= esc(ucfirst($l['product_type'])) ?></span>
                  <span class="status-pill status-<?= esc($l['status']) ?>"><?= esc(ucfirst($l['status'])) ?></span>
                </div>
                <small style="color:var(--muted);display:block;font-size:11px;margin-top:2px">
                  Selling: <?= esc($l['selling_start_date']) ?> to <?= esc($l['selling_end_date']) ?> &bull; Limits: <?= (int) $l['min_order_qty'] ?>&ndash;<?= (int) $l['max_order_qty'] ?> <?= esc($l['unit_label']) ?>
                </small>
                <small style="color:var(--ink2);font-size:11px"><?= (int) $l['available_qty'] ?> of <?= (int) $l['total_qty'] ?> <?= esc($l['unit_label']) ?> left</small>
              </div>
              <div style="text-align:right">
                <strong style="color:var(--green);font-size:15px"><?= format_php((float) $l['display_unit_price']) ?></strong>
                <small style="display:block;color:var(--muted);font-size:11px">per <?= esc($l['unit_label']) ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <h2>Incoming Supplier Orders</h2>
        <a href="<?= site_url('farmer/orders') ?>" class="btn btn-sm btn-secondary">All Orders</a>
      </div>
      <div class="panel-body" style="padding:0">
        <?php if (empty($orders)): ?>
          <div style="padding:28px;text-align:center;color:var(--muted)">No incoming orders from suppliers yet.</div>
        <?php else: ?>
          <?php foreach (array_slice($orders, 0, 5) as $o): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:14px 18px;border-bottom:1px solid var(--border);flex-wrap:wrap">
              <img src="<?= esc($o['photo_url']) ?>" alt="<?= esc($o['product_name']) ?>" class="order-thumb">
              <div style="flex:1;min-width:160px">
                <strong style="font-size:13px;display:block"><?= esc($o['product_name']) ?> (#<?= esc($o['order_code']) ?>)</strong>
                <small style="color:var(--muted);font-size:11px">Supplier: <?= esc($o['supplier_name']) ?> &bull; Pickup: <strong><?= esc($o['preferred_pickup_date']) ?></strong></small>
                <div style="margin-top:4px">
                  <span class="status-pill status-<?= esc($o['order_status'] === 'accepted' ? 'active' : $o['order_status']) ?>"><?= esc(ucfirst($o['order_status'])) ?></span>
                </div>
              </div>
              <div style="text-align:right">
                <strong style="color:var(--green)"><?= format_php((float) $o['total_amount']) ?></strong>
                <a href="<?= site_url('farmer/orders') ?>" class="btn btn-sm btn-secondary" style="display:block;margin-top:4px">Review</a>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
