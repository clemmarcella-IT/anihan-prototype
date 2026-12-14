<div class="page-wrap">
  <div class="portal-hero hero-agworker">
    <div class="hero-badge">Barangay Agri-Worker Portal &bull; <?= esc($user['barangay_name']) ?></div>
    <h1>Mabuhay, <?= esc(explode(' ', $user['full_name'])[0]) ?>!</h1>
    <p>Register and assist low-literacy farmers in your assigned barangay, set its product prices, and monitor pickup orders.</p>
    <div class="quick-actions">
      <button type="button" class="btn" style="background:#f0c060;color:#222;font-weight:800" onclick="openModal('assistedModal')">+ Register Farmer</button>
      <a href="<?= site_url('ag-worker/pricing') ?>" class="btn">Manage Barangay Pricing</a>
      <a href="<?= site_url('ag-worker/orders') ?>" class="btn">Pickup Distribution Monitor</a>
    </div>
  </div>

  <div class="panel" style="margin-bottom:20px">
    <div class="panel-head">
      <div>
        <h2>LGU Admin Contact</h2>
        <small style="color:var(--muted)">Call the administrator for account or barangay support.</small>
      </div>
    </div>
    <div class="panel-body">
      <?php if (empty($adminContacts)): ?>
        <p style="margin:0;color:var(--muted)">No active administrator contact is available.</p>
      <?php else: ?>
        <div style="display:flex;flex-wrap:wrap;gap:14px 28px">
          <?php foreach ($adminContacts as $admin): ?>
            <div>
              <strong><?= esc($admin['full_name']) ?></strong>
              <?php if (trim((string) $admin['mobile_number']) !== ''): ?>
                <a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', (string) $admin['mobile_number'])) ?>" style="display:block;color:var(--green);font-weight:700">
                  <?= esc($admin['mobile_number']) ?>
                </a>
              <?php else: ?>
                <span style="display:block;color:var(--muted)">Phone number not provided</span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-label">Farmers in My Barangay</div>
      <div class="stat-value"><?= count($allMyFarmers) ?></div>
      <div class="stat-sub">low-literacy assisted growers</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Farmer Listings</div>
      <div class="stat-value"><?= (int) $totalListings ?></div>
      <div class="stat-sub">harvests &amp; livestock</div>
    </div>
  </div>

  <?= view('partials/weather_widget', ['roleCode' => 'ag_worker', 'locationText' => $user['full_address'] ?? 'Isulan, Sultan Kudarat']) ?>

  <form method="get" action="<?= site_url('ag-worker') ?>" class="filter-bar">
    <input type="hidden" name="order_filter" value="<?= esc($orderFilter) ?>">
    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search farmer, barangay, phone...">
      <button type="submit" class="btn btn-sm btn-primary">Search</button>
    </div>
  </form>

  <div class="filter-tabs" style="margin-bottom:14px">
    <a href="<?= site_url('ag-worker?order_filter=all&q=' . urlencode($q)) ?>" class="filter-tab <?= $orderFilter === 'all' ? 'active' : '' ?>">All Farmers</a>
    <a href="<?= site_url('ag-worker?order_filter=pending&q=' . urlencode($q)) ?>" class="filter-tab <?= $orderFilter === 'pending' ? 'active' : '' ?>">
      Pending Orders
      <?php if ((int) $totalPendingOrders > 0): ?>
        <span style="display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;margin-left:4px;border-radius:999px;background:#dc2626;color:#fff;font-size:11px;font-weight:800"><?= (int) $totalPendingOrders ?></span>
      <?php endif; ?>
    </a>
  </div>

  <div class="panel">
    <div class="panel-head">
      <div>
        <h2>Low-Literacy Farmers in <?= esc($user['barangay_name']) ?> (<span data-live-search-count><?= count($farmers) ?></span>)</h2>
        <small style="color:var(--muted)">Only low-literacy farmer accounts assigned to your barangay are shown.</small>
      </div>
      <button type="button" class="btn-pdf" onclick="exportFarmersPDF()">&#128196; Export PDF</button>
    </div>
    <div class="panel-body" style="padding:0">
      <div class="table-wrap">
        <table class="data-table mobile-cards-table">
          <thead>
            <tr>
              <th>Farmer &amp; Pass Code</th>
              <th>Barangay / Location</th>
              <th>Phone</th>
              <th>Pending Orders</th>
              <th>Listings</th>
              <th>Assist Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($farmers)): ?>
              <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--muted)">No low-literacy farmers found in your assigned barangay.</td></tr>
            <?php else: ?>
              <?php foreach ($farmers as $f): ?>
                <tr>
                  <td data-label="Farmer">
                    <div>
                      <strong><?= esc($f['full_name']) ?></strong>
                      <small style="display:block;color:var(--muted);font-size:11px">ID: <?= esc($f['user_code']) ?> &bull; Pass Code: <strong style="color:var(--green)"><?= esc($f['pass_code'] ?? '—') ?></strong></small>
                    </div>
                  </td>
                  <td data-label="Location"><?= esc($f['full_address']) ?></td>
                  <td data-label="Phone"><a href="tel:<?= esc($f['mobile_number']) ?>" style="color:var(--green);font-weight:700"><?= esc($f['mobile_number']) ?></a></td>
                  <td data-label="Pending Orders">
                    <?php if ((int) $f['pending_order_count'] > 0): ?>
                      <a href="<?= site_url('ag-worker/orders?status=pending&q=' . urlencode($f['full_name'])) ?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:28px;padding:0 8px;border-radius:999px;background:#dc2626;color:#fff;font-size:13px;font-weight:800;text-decoration:none" aria-label="<?= (int) $f['pending_order_count'] ?> pending orders"><?= (int) $f['pending_order_count'] ?></a>
                    <?php else: ?>
                      <span style="color:var(--muted)">0</span>
                    <?php endif; ?>
                  </td>
                  <td data-label="Listings"><strong><?= (int) $f['listing_count'] ?></strong></td>
                  <td data-label="Action">
                    <form method="post" action="<?= site_url('ag-worker/farmers/assist/' . $f['id']) ?>">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-primary">&#128273; Assist &amp; Manage Listings</button>
                    </form>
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

<!-- REGISTER FARMER MODAL -->
<div class="modal-backdrop hidden" id="assistedModal">
  <div class="modal-box" style="max-width:540px">
    <div class="modal-head">
      <h2>Register Farmer Account</h2>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" action="<?= site_url('ag-worker/farmers/create') ?>">
      <?= csrf_field() ?>
      <div class="modal-body">
        <p style="font-size:12px;color:var(--muted);margin-bottom:14px">
          Create a farmer account with a secure Pass Code in <?= esc($user['barangay_name']) ?>.
        </p>
        <div class="form-row">
          <div class="form-group">
            <label for="afName">Farmer Full Name *</label>
            <input type="text" name="full_name" id="afName" required placeholder="e.g. Mang Danilo Ramos">
          </div>
          <div class="form-group">
            <label for="afPhone">Mobile Number *</label>
            <input type="tel" name="mobile_number" id="afPhone" required placeholder="0918-771-3344" inputmode="tel" pattern="[0-9+() -]*" data-numeric-input="phone">
          </div>
        </div>
        <div class="form-group">
          <label for="afBarangay">Assigned Barangay</label>
          <input type="text" id="afBarangay" value="<?= esc($user['barangay_name']) ?>" readonly style="background:var(--cream)">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="afPurok">Purok / Sitio</label>
            <input type="text" name="purok_street" id="afPurok" placeholder="e.g. Purok 4">
          </div>
          <div class="form-group">
            <label for="afMuni">Municipality</label>
            <input type="text" name="municipality_name" id="afMuni" value="Isulan" readonly style="background:var(--cream)">
          </div>
        </div>
        <div class="form-group">
          <label for="afProv">Province</label>
          <input type="text" name="province_name" id="afProv" value="Sultan Kudarat" readonly style="background:var(--cream)">
        </div>
        <div class="form-group">
          <label for="afComm">Primary Commodities</label>
          <input type="text" name="commodities" id="afComm" placeholder="e.g. Kamatis, Palay, Cattle, Eggs">
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Submit Farmer Account</button>
      </div>
    </form>
  </div>
</div>

<script>
  function exportFarmersPDF() {
    var rows = <?= json_encode(array_map(fn ($f) => [
        $f['full_name'],
        $f['user_code'],
        $f['pass_code'] ?? '',
        $f['full_address'],
        $f['mobile_number'],
    ], $farmers)) ?>;
    if (!rows.length) { showToast('No records to export.', 'error'); return; }
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFillColor(61, 36, 2);
    doc.rect(0, 0, 297, 20, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(13);
    doc.text(<?= json_encode('A.N.I.H.A.N. — Farmers in ' . ($user['barangay_name'] ?? 'Assigned Barangay')) ?>, 14, 13);
    doc.autoTable({ startY: 25, head: [['Farmer', 'Code', 'Pass Code', 'Location', 'Phone']], body: rows, headStyles: { fillColor: [61, 36, 2] } });
    doc.save('ANIHAN_Assisted_Farmers.pdf');
  }
</script>
