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
            <div class="table-wrap">
              <table class="data-table mobile-cards-table">
                <thead>
                  <tr><th>Product</th><th>Farmer</th><th>Quantity</th><th>Pickup Date</th><th>Status</th><th>Total</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($activeOrders as $o): ?>
                    <tr>
                      <td data-label="Product">
                        <div style="display:flex;align-items:center;gap:10px">
                          <img src="<?= esc($o['photo_url']) ?>" alt="<?= esc($o['product_name']) ?>" class="order-thumb" data-photo-gallery="<?= esc(json_encode($o['photo_urls'] ?? [$o['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                          <div><strong><?= esc($o['product_name']) ?></strong><small style="display:block;color:var(--muted)">#<?= esc($o['order_code']) ?></small></div>
                        </div>
                      </td>
                      <td data-label="Farmer"><?= esc($o['farmer_name']) ?></td>
                      <td data-label="Quantity"><?= (int) $o['quantity_ordered'] ?> <?= esc($o['unit_label']) ?></td>
                      <td data-label="Pickup Date"><?= esc($o['preferred_pickup_date']) ?></td>
                      <td data-label="Status">
                        <span class="status-pill <?= $o['order_status'] === 'pending' ? 'status-pending' : 'status-active' ?>">
                          <?= $o['order_status'] === 'pending' ? 'Awaiting Farmer Decision' : esc($labels[(int) $o['current_step'] - 1] ?? 'Accepted') ?>
                        </span>
                      </td>
                      <td data-label="Total"><strong style="color:var(--green)"><?= format_php((float) $o['total_amount']) ?></strong></td>
                      <td data-label="Action"><a href="<?= site_url('supplier/chat?order_id=' . $o['id']) ?>" class="btn btn-sm btn-secondary">Chat Farmer</a></td>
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
          <h2>Active Harvests Ready for Pickup</h2>
          <a href="<?= site_url('supplier/shop') ?>" class="btn btn-sm btn-primary">Browse All</a>
        </div>
        <div class="panel-body" style="padding:0">
          <?php if (empty($recommended)): ?>
            <div style="padding:28px;text-align:center;color:var(--muted)">No active harvests are available right now.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="data-table mobile-cards-table">
                <thead>
                  <tr><th>Product</th><th>Category</th><th>Barangay</th><th>Price</th><th>Order Limits</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($recommended as $item): ?>
                    <tr>
                      <td data-label="Product">
                        <div style="display:flex;align-items:center;gap:10px">
                          <img src="<?= esc($item['photo_url']) ?>" alt="<?= esc($item['product_name']) ?>" class="order-thumb" data-photo-gallery="<?= esc(json_encode($item['photo_urls'] ?? [$item['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                          <strong><?= esc($item['product_name']) ?></strong>
                        </div>
                      </td>
                      <td data-label="Category"><span class="cat-tag cat-<?= esc($item['product_type']) ?>"><?= esc(ucfirst($item['product_type'])) ?></span></td>
                      <td data-label="Barangay"><?= esc($item['barangay_name']) ?>, <?= esc($item['municipality_name']) ?></td>
                      <td data-label="Price"><strong style="color:var(--green)"><?= format_php((float) $item['display_unit_price']) ?> / <?= esc($item['unit_label']) ?></strong></td>
                      <td data-label="Order Limits">
                        <span class="badge badge-pickup">Supplier Pickup</span>
                        <small style="display:block;margin-top:5px">Min <?= (int) $item['min_order_qty'] ?> &ndash; Max <?= (int) $item['max_order_qty'] ?></small>
                      </td>
                      <td data-label="Action"><a href="<?= site_url('supplier/shop') ?>" class="btn btn-primary btn-sm">Schedule Pickup</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div>
      <div class="panel">
        <div class="panel-head"><h2>Direct Farmer Contacts</h2></div>
        <div class="panel-body" style="padding:0">
          <p style="font-size:12px;color:var(--muted);margin:14px 16px 12px">Coordinate pickup directly at the farmer's barangay gate with zero middleman markups.</p>
          <?php if (empty($farmerContacts)): ?>
            <p style="padding:0 18px 16px;color:var(--muted);font-size:13px">No farmer contacts found.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="data-table mobile-cards-table">
                <thead>
                  <tr><th>Farmer</th><th>Farm &amp; Barangay</th><th>Phone</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($farmerContacts as $f): ?>
                    <tr>
                      <td data-label="Farmer"><strong><?= esc($f['full_name']) ?></strong></td>
                      <td data-label="Farm & Barangay"><?= esc($f['farm_name'] ?? 'Farmstead') ?> &bull; <?= esc($f['barangay_name']) ?></td>
                      <td data-label="Phone"><a href="tel:<?= esc($f['mobile_number']) ?>" style="font-size:12px;color:var(--green);font-weight:700"><?= esc($f['mobile_number']) ?></a></td>
                      <td data-label="Action"><a href="<?= site_url('supplier/shop') ?>" class="btn btn-sm btn-secondary">Browse</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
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
