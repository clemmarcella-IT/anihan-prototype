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
      <img src="<?= esc(! empty($agWorkerContact['avatar_url']) ? $agWorkerContact['avatar_url'] : 'https://images.unsplash.com/photo-1607748862156-7c548e7e98f4?w=200&q=80') ?>" alt="Agri-Worker" class="profile-photo-viewer" style="width:58px;height:58px;border-radius:50%;object-fit:cover;border:3px solid #c9861a">
      <div>
        <span style="display:inline-flex;background:#c9861a;color:#fff;font-size:10px;font-weight:800;padding:2px 8px;border-radius:12px;margin-bottom:4px">BARANGAY AGRI-WORKER ASSISTANCE</span>
        <h2 style="font-size:16px;font-weight:800;color:#3a2002">Need help setting prices, weighing livestock, or encoding listings?</h2>
        <?php if (! empty($agWorkerContact)): ?>
          <p style="font-size:12px;color:#6b4712">Contact your Agri-Worker, <strong><?= esc($agWorkerContact['full_name']) ?></strong>, for barangay pricing &amp; Pass Code assistance.</p>
        <?php else: ?>
          <p style="font-size:12px;color:#6b4712">No Agri-Worker contact is linked to your account yet.</p>
        <?php endif; ?>
      </div>
    </div>
    <?php if (! empty($agWorkerContact['mobile_number'])): ?>
      <?php $workerPhoneLink = preg_replace('/[^0-9+]/', '', (string) $agWorkerContact['mobile_number']); ?>
      <a href="tel:<?= esc($workerPhoneLink) ?>" style="background:#2e6f40;color:#fff;border-radius:10px;padding:10px 16px;font-size:15px;font-weight:800">&#128222; <?= esc($agWorkerContact['mobile_number']) ?></a>
    <?php endif; ?>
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
          <div class="table-wrap">
            <table class="data-table mobile-cards-table">
              <thead>
                <tr><th>Product</th><th>Selling Period</th><th>Stock &amp; Limits</th><th>Price</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($listings as $l): ?>
                  <tr>
                    <td data-label="Product">
                      <div style="display:flex;align-items:center;gap:10px">
                        <img src="<?= esc($l['photo_url']) ?>" alt="<?= esc($l['product_name']) ?>" class="order-thumb" data-photo-gallery="<?= esc(json_encode($l['photo_urls'] ?? [$l['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                        <div>
                          <strong><?= esc($l['product_name']) ?></strong>
                          <span class="cat-tag cat-<?= esc($l['product_type']) ?>"><?= esc(ucfirst($l['product_type'])) ?></span>
                        </div>
                      </div>
                    </td>
                    <td data-label="Selling Period"><?= esc($l['selling_start_date']) ?> &ndash; <?= esc($l['selling_end_date']) ?></td>
                    <td data-label="Stock & Limits">
                      <strong><?= (int) $l['available_qty'] ?> / <?= (int) $l['total_qty'] ?> <?= esc($l['unit_label']) ?></strong>
                      <small style="display:block;color:var(--muted)">Min <?= (int) $l['min_order_qty'] ?> &bull; Max <?= (int) $l['max_order_qty'] ?></small>
                    </td>
                    <td data-label="Price"><strong style="color:var(--green)"><?= format_php((float) $l['display_unit_price']) ?> / <?= esc($l['unit_label']) ?></strong></td>
                    <td data-label="Status"><span class="status-pill status-<?= esc($l['status']) ?>"><?= esc(ucfirst($l['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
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
          <div class="table-wrap">
            <table class="data-table mobile-cards-table">
              <thead>
                <tr><th>Order &amp; Product</th><th>Supplier</th><th>Pickup Date</th><th>Status</th><th>Total</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $o): ?>
                  <tr>
                    <td data-label="Order & Product">
                      <div style="display:flex;align-items:center;gap:10px">
                        <img src="<?= esc($o['photo_url']) ?>" alt="<?= esc($o['product_name']) ?>" class="order-thumb" data-photo-gallery="<?= esc(json_encode($o['photo_urls'] ?? [$o['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                        <div><strong><?= esc($o['product_name']) ?></strong><small style="display:block;color:var(--muted)">#<?= esc($o['order_code']) ?></small></div>
                      </div>
                    </td>
                    <td data-label="Supplier"><?= esc($o['supplier_name']) ?></td>
                    <td data-label="Pickup Date"><?= esc($o['preferred_pickup_date']) ?></td>
                    <td data-label="Status"><span class="status-pill status-<?= esc($o['order_status'] === 'accepted' ? 'active' : $o['order_status']) ?>"><?= esc(ucfirst($o['order_status'])) ?></span></td>
                    <td data-label="Total"><strong style="color:var(--green)"><?= format_php((float) $o['total_amount']) ?></strong></td>
                    <td data-label="Action"><a href="<?= site_url('farmer/orders') ?>" class="btn btn-sm btn-secondary">Review</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
