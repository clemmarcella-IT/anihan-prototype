<div class="page-wrap">
  <div class="portal-hero hero-supplier">
    <div class="hero-badge">Verified Supplier Account &bull; Pickup Only</div>
    <h1>Good day, <?= esc(explode(' ', $user['full_name'])[0]) ?>!</h1>
    <p><?= esc($user['business_name'] ?: $user['full_name']) ?> &bull; <?= esc($user['location_short']) ?> &mdash; Direct farmgate pricing set per barangay with Supplier Pickup coordination.</p>
    <div class="quick-actions">
      <a href="<?= site_url('supplier/shop') ?>" class="btn" style="background:#f0c060;color:#332200;font-weight:800">Browse Active Harvests</a>
      <a href="<?= site_url('supplier/orders') ?>" class="btn">Track Pickup Orders</a>
      <a href="<?= site_url('supplier/account') ?>" class="btn">Profile &amp; Weather</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-label">Active Pickup Orders</div>
      <div class="stat-value"><?= count($activeOrders) ?></div>
      <div class="stat-sub">pending or scheduled pickup</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Completed Pickups</div>
      <div class="stat-value"><?= (int) $completedCount ?></div>
      <div class="stat-sub">collected at farm gate</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total Purchased</div>
      <div class="stat-value" style="font-size:21px"><?= format_php((float) $totalSpent) ?></div>
      <div class="stat-sub">direct from local farmers</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Active Listings</div>
      <div class="stat-value"><?= (int) $availableCount ?></div>
      <div class="stat-sub">open within selling period</div>
    </div>
  </div>

  <?= view('partials/weather_widget', ['roleCode' => 'supplier', 'locationText' => $user['full_address'] ?? 'Isulan, Sultan Kudarat']) ?>

  <div class="two-col">
    <div>
      <div class="panel">
        <div class="panel-head">
          <h2>Active Pickup Orders</h2>
          <a href="<?= site_url('supplier/orders') ?>" class="btn btn-sm btn-secondary">View All Orders</a>
        </div>
        <div class="panel-body" style="padding:0">
          <?php if (empty($activeOrders)): ?>
            <div style="padding:28px;text-align:center;color:var(--muted)">
              <p>No active pickup orders right now.</p>
              <a href="<?= site_url('supplier/shop') ?>" class="btn btn-sm btn-primary" style="margin-top:10px">Browse Harvests</a>
            </div>
          <?php else: ?>
            <?php $labels = order_step_labels(); ?>
            <?php foreach ($activeOrders as $o): ?>
              <div style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:14px;flex-wrap:wrap">
                <img src="<?= esc($o['photo_url']) ?>" alt="<?= esc($o['product_name']) ?>" class="order-thumb">
                <div style="flex:1;min-width:170px">
                  <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                    <strong style="font-size:14px"><?= esc($o['product_name']) ?></strong>
                    <span class="badge badge-pickup">Supplier Pickup</span>
                  </div>
                  <div style="font-size:12px;color:var(--muted);margin-top:2px">
                    Farmer: <?= esc($o['farmer_name']) ?> &bull; <?= (int) $o['quantity_ordered'] ?> <?= esc($o['unit_label']) ?> &bull; Pickup: <strong><?= esc($o['preferred_pickup_date']) ?></strong>
                  </div>
                  <div style="margin-top:6px">
                    <span class="status-pill <?= $o['order_status'] === 'pending' ? 'status-pending' : 'status-active' ?>">
                      <?= $o['order_status'] === 'pending' ? 'Awaiting Farmer Decision' : esc($labels[(int) $o['current_step'] - 1] ?? 'Accepted') ?>
                    </span>
                  </div>
                </div>
                <div style="text-align:right">
                  <strong style="font-size:16px;color:var(--green);display:block"><?= format_php((float) $o['total_amount']) ?></strong>
                  <a href="<?= site_url('supplier/chat?order_id=' . $o['id']) ?>" class="btn btn-sm btn-secondary" style="margin-top:6px">Chat Farmer</a>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <h2>Active Harvests Ready for Pickup</h2>
          <a href="<?= site_url('supplier/shop') ?>" class="btn btn-sm btn-primary">Browse All</a>
        </div>
        <div class="panel-body">
          <div class="product-grid">
            <?php foreach ($recommended as $item): ?>
              <div class="product-card">
                <img class="card-img" src="<?= esc($item['photo_url']) ?>" alt="<?= esc($item['product_name']) ?>" loading="lazy">
                <div class="card-body">
                  <div class="card-top">
                    <div class="item-name"><?= esc($item['product_name']) ?></div>
                    <span class="cat-tag cat-<?= esc($item['product_type']) ?>"><?= esc(ucfirst($item['product_type'])) ?></span>
                  </div>
                  <div class="item-english"><?= esc($item['barangay_name']) ?>, <?= esc($item['municipality_name']) ?></div>
                  <div class="card-price">
                    <?= format_php((float) $item['display_unit_price']) ?>
                    <span>/ <?= esc($item['unit_label']) ?></span>
                  </div>
                  <div class="card-meta" style="margin-top:8px">
                    <span class="badge badge-pickup">Supplier Pickup</span>
                    <span class="badge badge-limit">Min <?= (int) $item['min_order_qty'] ?> &ndash; Max <?= (int) $item['max_order_qty'] ?></span>
                  </div>
                </div>
                <div class="card-footer">
                  <a href="<?= site_url('supplier/shop') ?>" class="btn btn-primary btn-sm btn-full">Schedule Pickup</a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div>
      <div class="panel">
        <div class="panel-head"><h2>Direct Farmer Contacts</h2></div>
        <div class="panel-body" style="padding:16px">
          <p style="font-size:12px;color:var(--muted);margin-bottom:12px">Coordinate pickup directly at the farmer's barangay gate with zero middleman markups.</p>
          <div style="display:flex;flex-direction:column;gap:10px">
            <?php foreach ($farmerContacts as $f): ?>
              <div style="display:flex;align-items:center;gap:10px;padding:10px;background:var(--cream);border-radius:8px">
                <div class="chip-av"><?= esc(user_initials($f['full_name'])) ?></div>
                <div style="flex:1;min-width:0">
                  <strong style="font-size:13px;display:block"><?= esc($f['full_name']) ?></strong>
                  <small style="color:var(--muted);font-size:11px;display:block"><?= esc($f['farm_name'] ?? 'Farmstead') ?> &bull; <?= esc($f['barangay_name']) ?></small>
                  <a href="tel:<?= esc($f['mobile_number']) ?>" style="font-size:11px;color:var(--green);font-weight:700"><?= esc($f['mobile_number']) ?></a>
                </div>
                <a href="<?= site_url('supplier/shop') ?>" class="btn btn-sm btn-secondary">Browse</a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><h2>Supplier Pickup Policy</h2></div>
        <div class="panel-body" style="font-size:13px;color:var(--ink2);line-height:1.6">
          <p style="margin-bottom:10px"><strong>1. Supplier Pickup Only:</strong> Suppliers collect orders directly from the farmer's farm gate. Delivery services are not included.</p>
          <p style="margin-bottom:10px"><strong>2. Preferred Pickup Date:</strong> Select your preferred collection date when placing an order.</p>
          <p><strong>3. Farmer Confirmation:</strong> Farmers can accept or reject pickup orders; rejected orders restore stock automatically.</p>
        </div>
      </div>
    </div>
  </div>
</div>
