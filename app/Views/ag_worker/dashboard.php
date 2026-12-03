<div class="page-wrap">
  <div class="portal-hero hero-agworker">
    <div class="hero-badge">Barangay Agri-Worker Portal &bull; <?= esc($user['barangay_name']) ?></div>
    <h1>Mabuhay, <?= esc(explode(' ', $user['full_name'])[0]) ?>!</h1>
    <p>Create accounts for farmers with low literacy levels, set product prices per barangay, and assist farmers with listings &amp; pickup orders.</p>
    <div class="quick-actions">
      <button type="button" class="btn" style="background:#f0c060;color:#222;font-weight:800" onclick="openModal('assistedModal')">+ Register Low-Tech Farmer</button>
      <a href="<?= site_url('ag-worker/pricing') ?>" class="btn">Manage Barangay Pricing</a>
      <a href="<?= site_url('ag-worker/orders') ?>" class="btn">Pickup Distribution Monitor</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-label">My Registered Farmers</div>
      <div class="stat-value"><?= count($allMyFarmers) ?></div>
      <div class="stat-sub">low-literacy assisted growers</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Approved &amp; Active</div>
      <div class="stat-value" style="color:var(--green)"><?= (int) $activeCount ?></div>
      <div class="stat-sub">ready for assisted selling</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Pending LGU Approval</div>
      <div class="stat-value" style="color:var(--gold)"><?= (int) $pendingCount ?></div>
      <div class="stat-sub">awaiting Municipal Admin</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Farmer Listings</div>
      <div class="stat-value"><?= (int) $totalListings ?></div>
      <div class="stat-sub">harvests &amp; livestock</div>
    </div>
  </div>

  <?= view('partials/weather_widget', ['roleCode' => 'ag_worker', 'locationText' => $user['full_address'] ?? 'Isulan, Sultan Kudarat']) ?>

  <form method="get" action="<?= site_url('ag-worker') ?>" class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('ag-worker?status=all&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'all' ? 'active' : '' ?>">All (<?= count($allMyFarmers) ?>)</a>
      <a href="<?= site_url('ag-worker?status=active&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'active' ? 'active' : '' ?>">Approved &amp; Active</a>
      <a href="<?= site_url('ag-worker?status=pending_approval&q=' . urlencode($q)) ?>" class="filter-tab <?= $statusFilter === 'pending_approval' ? 'active' : '' ?>">Pending Approval</a>
    </div>
    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search farmer, barangay, phone...">
      <button type="submit" class="btn btn-sm btn-primary">Search</button>
    </div>
  </form>

  <div class="panel">
    <div class="panel-head">
      <div>
        <h2>My Low-Literacy Farmers Registry (<?= count($farmers) ?>)</h2>
        <small style="color:var(--muted)">Restricted strictly to low-literacy farmer accounts created by you (non-tech assisted access only)</small>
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
              <th>Notes / RSBSA</th>
              <th>Status</th>
              <th>Listings</th>
              <th>Assist Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($farmers)): ?>
              <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--muted)">No registered farmers found.</td></tr>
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
                  <td data-label="Notes" style="font-size:12px;color:var(--muted)"><?= esc($f['notes'] ?? 'Low-tech assisted') ?></td>
                  <td data-label="Status">
                    <span class="status-pill status-<?= $f['status'] === 'active' ? 'active' : ($f['status'] === 'pending_approval' ? 'pending' : 'suspended') ?>">
                      <?= $f['status'] === 'pending_approval' ? 'Pending LGU Approval' : esc(ucfirst($f['status'])) ?>
                    </span>
                  </td>
                  <td data-label="Listings"><strong><?= (int) $f['listing_count'] ?></strong></td>
                  <td data-label="Action">
                    <?php if ($f['status'] === 'active'): ?>
                      <form method="post" action="<?= site_url('ag-worker/farmers/assist/' . $f['id']) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-primary">&#128273; Assist &amp; Manage Listings</button>
                      </form>
                    <?php else: ?>
                      <span style="font-size:11px;color:var(--gold);font-weight:700">Awaiting LGU Approval</span>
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

<!-- REGISTER LOW-TECH FARMER MODAL -->
<div class="modal-backdrop hidden" id="assistedModal">
  <div class="modal-box" style="max-width:540px">
    <div class="modal-head">
      <h2>Register Low-Literacy Farmer</h2>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" action="<?= site_url('ag-worker/farmers/create') ?>">
      <?= csrf_field() ?>
      <div class="modal-body">
        <p style="font-size:12px;color:var(--muted);margin-bottom:14px">
          Create an assisted account with a secure Pass Code. Submitted to LGU Admin for verification.
        </p>
        <div class="form-row">
          <div class="form-group">
            <label for="afName">Farmer Full Name *</label>
            <input type="text" name="full_name" id="afName" required placeholder="e.g. Mang Danilo Ramos">
          </div>
          <div class="form-group">
            <label for="afPhone">Mobile Number *</label>
            <input type="text" name="mobile_number" id="afPhone" required placeholder="0918-771-3344">
          </div>
        </div>
        <div class="form-group">
          <label for="afBrgySelect">Assigned Isulan Barangay *</label>
          <select name="barangay_id" id="afBrgySelect">
            <?php foreach ($barangays as $b): ?>
              <option value="<?= (int) $b['id'] ?>"><?= esc($b['barangay_name']) ?> — Isulan, Sultan Kudarat</option>
            <?php endforeach; ?>
          </select>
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
        <div class="form-row">
          <div class="form-group">
            <label for="afComm">Primary Commodities</label>
            <input type="text" name="commodities" id="afComm" placeholder="e.g. Kamatis, Palay, Cattle, Eggs">
          </div>
          <div class="form-group">
            <label for="afRsbsa">RSBSA Number</label>
            <input type="text" name="rsbsa_number" id="afRsbsa" placeholder="e.g. 03-49-08-099">
          </div>
        </div>
        <div class="form-group">
          <label for="afNotes">Literacy / Assistance Notes</label>
          <input type="text" name="notes" id="afNotes" value="Non-literate smallholder assisted by Agri-Worker">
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
        ucfirst(str_replace('_', ' ', $f['status'])),
    ], $farmers)) ?>;
    if (!rows.length) { showToast('No records to export.', 'error'); return; }
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFillColor(61, 36, 2);
    doc.rect(0, 0, 297, 20, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(13);
    doc.text('A.N.I.H.A.N. — Assisted Farmers Registry', 14, 13);
    doc.autoTable({ startY: 25, head: [['Farmer', 'Code', 'Pass Code', 'Location', 'Phone', 'Status']], body: rows, headStyles: { fillColor: [61, 36, 2] } });
    doc.save('ANIHAN_Assisted_Farmers.pdf');
  }
</script>
