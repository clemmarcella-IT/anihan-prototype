<div class="page-wrap">
  <div class="portal-hero hero-admin">
    <div class="hero-badge">Municipal Account Administration</div>
    <h1>Manage All Municipal Accounts</h1>
    <p>View and manage accounts across all barangays. Approve low-tech farmers registered by Agri-Workers, manage Supplier and Agri-Worker credentials, and provision verified accounts.</p>
    <div class="quick-actions">
      <button type="button" class="btn" style="background:#f0c060;color:#222;font-weight:800" onclick="openProvisionModal()">+ Provision New Account</button>
      <a href="<?= site_url('admin/accounts/deleted') ?>" class="btn btn-secondary">Deleted Accounts</a>
      <button type="button" class="btn-pdf" onclick="exportAccountsPDF()">&#128196; Export PDF</button>
    </div>
  </div>

  <form method="get" action="<?= site_url('admin/accounts') ?>" class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('admin/accounts?filter=all&q=' . urlencode($q)) ?>" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All (<?= count($allAccounts) ?>)</a>
      <a href="<?= site_url('admin/accounts?filter=lowTech&q=' . urlencode($q)) ?>" class="filter-tab <?= $filter === 'lowTech' ? 'active' : '' ?>">Low-Tech Assisted</a>
      <a href="<?= site_url('admin/accounts?filter=farmer&q=' . urlencode($q)) ?>" class="filter-tab <?= $filter === 'farmer' ? 'active' : '' ?>">Farmers</a>
      <a href="<?= site_url('admin/accounts?filter=supplier&q=' . urlencode($q)) ?>" class="filter-tab <?= $filter === 'supplier' ? 'active' : '' ?>">Suppliers</a>
      <a href="<?= site_url('admin/accounts?filter=ag_worker&q=' . urlencode($q)) ?>" class="filter-tab <?= $filter === 'ag_worker' ? 'active' : '' ?>">Agri-Workers</a>
      <a href="<?= site_url('admin/accounts?filter=pending_approval&q=' . urlencode($q)) ?>" class="filter-tab <?= $filter === 'pending_approval' ? 'active' : '' ?>">Pending Approval</a>
      <a href="<?= site_url('admin/accounts?filter=active&q=' . urlencode($q)) ?>" class="filter-tab <?= $filter === 'active' ? 'active' : '' ?>">Active</a>
      <a href="<?= site_url('admin/accounts?filter=suspended&q=' . urlencode($q)) ?>" class="filter-tab <?= $filter === 'suspended' ? 'active' : '' ?>">Suspended</a>
    </div>
    <input type="hidden" name="filter" value="<?= esc($filter) ?>">
    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search name, code, barangay...">
      <button type="submit" class="btn btn-sm btn-primary">Search</button>
    </div>
  </form>

  <div class="panel">
    <div class="panel-head"><h2>Municipal Registry (<span data-live-search-count><?= count($accounts) ?></span>)</h2></div>
    <div class="panel-body" style="padding:0">
      <div class="table-wrap">
        <table class="data-table mobile-cards-table">
          <thead>
            <tr>
              <th>User &amp; ID</th>
              <th>Role</th>
              <th>Contact</th>
              <th>Barangay / Location</th>
              <th>Source</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($accounts as $a):
              $st = $a['status'];
              $stClass = $st === 'active' ? 'status-active' : ($st === 'pending_approval' ? 'status-pending' : 'status-suspended');
            ?>
              <tr>
                <td data-label="User">
                  <div>
                    <strong><?= esc($a['full_name']) ?></strong>
                    <small style="display:block;color:var(--muted);font-size:11px">ID: <?= esc($a['user_code']) ?></small>
                    <?php if (! empty($a['is_low_tech'])): ?>
                      <span class="badge badge-both" style="font-size:9px;margin-top:2px">Low-Tech Assisted</span>
                    <?php endif; ?>
                  </div>
                </td>
                <td data-label="Role"><span class="cat-tag cat-<?= $a['role_code'] === 'farmer' ? 'crop' : ($a['role_code'] === 'supplier' ? 'livestock' : 'eggs') ?>"><?= esc($a['role_name']) ?></span></td>
                <td data-label="Contact"><div><?= esc($a['mobile_number']) ?><small style="display:block;color:var(--muted)"><?= esc($a['email']) ?></small></div></td>
                <td data-label="Location"><?= esc($a['full_address']) ?></td>
                <td data-label="Source"><?= ! empty($a['registered_by_name']) ? 'Assisted by ' . esc($a['registered_by_name']) : 'Direct' ?></td>
                <td data-label="Status"><span class="status-pill <?= $stClass ?>"><?= esc(ucwords(str_replace('_', ' ', $st))) ?></span></td>
                <td data-label="Actions">
                  <div style="display:flex;gap:5px;flex-wrap:wrap">
                    <?php if ($a['role_code'] === 'farmer' && $st !== 'active'): ?>
                      <form method="post" action="<?= site_url('admin/accounts/status/' . $a['id']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="active">
                        <button type="submit" class="btn btn-sm btn-primary">&#10003; Approve</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($a['role_code'] === 'farmer' && in_array($st, ['active', 'pending_approval'], true)): ?>
                      <form method="post" action="<?= site_url('admin/accounts/status/' . $a['id']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="disapproved">
                        <button type="submit" class="btn btn-sm btn-danger">Disapprove</button>
                      </form>
                    <?php elseif ($a['role_code'] !== 'lgu_admin'): ?>
                      <form method="post" action="<?= site_url('admin/accounts/status/' . $a['id']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= $st === 'active' ? 'suspended' : 'active' ?>">
                        <button type="submit" class="btn btn-sm btn-secondary"><?= $st === 'active' ? 'Suspend' : 'Activate' ?></button>
                      </form>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-secondary" onclick='openEditAccountModal(<?= json_encode($a, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                    <?php if ((int) $a['id'] !== (int) $user['id'] && $a['role_code'] !== 'lgu_admin'): ?>
                      <form method="post" action="<?= site_url('admin/accounts/delete/' . $a['id']) ?>" onsubmit="return confirm('Delete this account?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ACCOUNT MODAL (CREATE / EDIT) -->
<div class="modal-backdrop hidden" id="accountModal">
  <div class="modal-box" style="max-width:540px">
    <div class="modal-head">
      <h2 id="amTitle">Provision New Account</h2>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" action="<?= site_url('admin/accounts/save') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="user_id" id="amId" value="0">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="amName">Full Name *</label>
            <input type="text" name="full_name" id="amName" required>
          </div>
          <div class="form-group">
            <label for="amRole">Role *</label>
            <select name="role_code" id="amRole">
              <option value="farmer">Farmer</option>
              <option value="supplier">Supplier</option>
              <option value="ag_worker">Agri-Worker</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="amEmail">Email *</label>
            <input type="email" name="email" id="amEmail" required>
          </div>
          <div class="form-group">
            <label for="amPhone">Mobile Number</label>
            <input type="text" name="mobile_number" id="amPhone" placeholder="0917-000-0000">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="amStatus">Account Status</label>
            <select name="status" id="amStatus">
              <option value="active">Active</option>
              <option value="pending_approval">Pending Approval</option>
              <option value="suspended">Suspended</option>
              <option value="disapproved">Disapproved</option>
            </select>
          </div>
          <div class="form-group" id="amPassWrap">
            <label for="amPass">Initial Password</label>
            <input type="password" name="password" id="amPass" value="password123">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="amPurok">Purok / Street</label>
            <input type="text" name="purok_street" id="amPurok" placeholder="Purok 1">
          </div>
          <div class="form-group">
            <label for="amBrgy">Barangay (Isulan Only)</label>
            <select name="barangay_id" id="amBrgy" required>
              <?php foreach ($barangays as $b): ?>
                <option value="<?= (int) $b['id'] ?>"><?= esc($b['barangay_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="amMuni">Municipality</label>
            <input type="text" name="municipality_name" id="amMuni" value="Isulan" readonly style="background:var(--cream)">
          </div>
          <div class="form-group">
            <label for="amProv">Province</label>
            <input type="text" name="province_name" id="amProv" value="Sultan Kudarat" readonly style="background:var(--cream)">
          </div>
        </div>
        <div class="form-group">
          <label for="amNotes">RSBSA / Notes</label>
          <input type="text" name="notes" id="amNotes">
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Account</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openProvisionModal() {
    document.getElementById('amTitle').textContent = 'Provision New Account';
    document.getElementById('amId').value = '0';
    document.getElementById('amName').value = '';
    document.getElementById('amRole').value = 'farmer';
    document.getElementById('amEmail').value = '';
    document.getElementById('amPhone').value = '';
    document.getElementById('amStatus').value = 'active';
    document.getElementById('amPassWrap').style.display = 'block';
    document.getElementById('amPurok').value = '';
    document.getElementById('amBrgy').selectedIndex = 0;
    document.getElementById('amMuni').value = 'Isulan';
    document.getElementById('amProv').value = 'Sultan Kudarat';
    document.getElementById('amNotes').value = '';
    openModal('accountModal');
  }

  function openEditAccountModal(a) {
    document.getElementById('amTitle').textContent = 'Edit Account — ' + a.full_name;
    document.getElementById('amId').value = a.id;
    document.getElementById('amName').value = a.full_name;
    document.getElementById('amRole').value = a.role_code;
    document.getElementById('amEmail').value = a.email;
    document.getElementById('amPhone').value = a.mobile_number;
    document.getElementById('amStatus').value = a.status;
    document.getElementById('amPassWrap').style.display = 'none';
    document.getElementById('amPurok').value = a.purok_street || '';
    document.getElementById('amBrgy').value = a.barangay_id || '1';
    document.getElementById('amMuni').value = 'Isulan';
    document.getElementById('amProv').value = 'Sultan Kudarat';
    document.getElementById('amNotes').value = a.notes || '';
    openModal('accountModal');
  }

  function exportAccountsPDF() {
    var rows = <?= json_encode(array_map(fn ($a) => [
        $a['full_name'],
        $a['user_code'],
        $a['role_name'],
        $a['mobile_number'],
        $a['full_address'],
        ucwords(str_replace('_', ' ', $a['status'])),
    ], $accounts)) ?>;
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFillColor(27, 79, 44);
    doc.rect(0, 0, 297, 20, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(13);
    doc.text('A.N.I.H.A.N. — Municipal Accounts Registry', 14, 13);
    doc.autoTable({ startY: 25, head: [['Name', 'Code', 'Role', 'Phone', 'Location', 'Status']], body: rows, headStyles: { fillColor: [27, 79, 44] } });
    doc.save('ANIHAN_Municipal_Accounts.pdf');
  }
</script>
