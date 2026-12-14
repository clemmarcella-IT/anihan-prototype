<div class="page-wrap">
  <div class="portal-hero hero-admin">
    <div class="hero-badge">Municipal Account Administration</div>
    <h1><?= $selectedCategory ? 'Manage ' . esc($selectedCategory['singular']) . ' Accounts' : 'Manage Municipal Accounts' ?></h1>
    <p><?= $selectedCategory
        ? ($selectedCategory['role_code'] === 'farmer'
            ? 'View Farmer accounts on this page.'
            : 'View and manage only ' . esc($selectedCategory['singular']) . ' accounts on this page.')
        : 'Choose a role-specific account page to manage its accounts separately.' ?></p>
    <div class="quick-actions">
      <?php if (! $selectedCategory || $selectedCategory['role_code'] === 'ag_worker'): ?>
        <button type="button" class="btn" style="background:#f0c060;color:#222;font-weight:800" onclick="openProvisionModal()">+ Provision Agri-Worker</button>
      <?php endif; ?>
      <a href="<?= site_url('admin/accounts/deleted') ?>" class="btn btn-secondary">Deleted Accounts</a>
      <?php if ($selectedCategory): ?>
        <button type="button" class="btn-pdf" onclick="exportAccountsPDF()">&#128196; Export PDF</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('admin/accounts') ?>" class="filter-tab <?= $selectedCategory ? '' : 'active' ?>">Overview</a>
      <?php foreach ($accountCategories as $category): ?>
        <a href="<?= site_url('admin/accounts/' . $category['slug']) ?>" class="filter-tab <?= $selectedCategory && $selectedCategory['role_code'] === $category['role_code'] ? 'active' : '' ?>">
          <?= esc($category['title']) ?> (<?= (int) $category['count'] ?>)
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($selectedCategory): ?>
    <?php $farmersReadOnly = $selectedCategory['role_code'] === 'farmer'; ?>
    <form method="get" action="<?= site_url('admin/accounts/' . $selectedCategory['slug']) ?>" class="filter-bar">
      <?php if ($farmersReadOnly): ?>
        <div class="barangay-filter">
          <svg class="barangay-filter-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
          <select name="barangay_id" aria-label="Filter farmers by barangay">
            <option value="0" <?= $barangayId === 0 ? 'selected' : '' ?>>All Barangays</option>
            <?php foreach ($barangays as $barangay): ?>
              <option value="<?= (int) $barangay['id'] ?>" <?= $barangayId === (int) $barangay['id'] ? 'selected' : '' ?>>
                <?= esc($barangay['barangay_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <svg class="barangay-filter-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </div>
      <?php endif; ?>
      <div class="search-box">
        <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search name, code, barangay...">
        <button type="submit" class="btn btn-sm btn-primary">Search</button>
      </div>
    </form>

    <div class="panel">
      <div class="panel-head"><h2><?= esc($selectedCategory['title']) ?> (<span data-live-search-count><?= count($accounts) ?></span>)</h2></div>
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
                <?php if (! $farmersReadOnly): ?>
                <th>Actions</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($accounts)): ?>
                <tr><td colspan="<?= $farmersReadOnly ? 5 : 6 ?>" style="text-align:center;color:var(--muted)">No <?= esc(strtolower($selectedCategory['singular'])) ?> accounts match the selected filters.</td></tr>
              <?php endif; ?>
              <?php foreach ($accounts as $a): ?>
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
                  <td data-label="Source">
                    <?php if ($a['role_code'] === 'ag_worker'): ?>
                      Created by LGU Admin
                    <?php elseif (! empty($a['registered_by_name'])): ?>
                      Assisted by <?= esc($a['registered_by_name']) ?>
                    <?php else: ?>
                      Direct
                    <?php endif; ?>
                  </td>
                  <?php if (! $farmersReadOnly): ?>
                  <td data-label="Actions">
                    <div style="display:flex;gap:5px;flex-wrap:wrap">
                      <button type="button" class="btn btn-sm btn-secondary" onclick='openEditAccountModal(<?= json_encode($a, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                      <?php if ((int) $a['id'] !== (int) $user['id'] && $a['role_code'] !== 'lgu_admin'): ?>
                        <form method="post" action="<?= site_url('admin/accounts/delete/' . $a['id']) ?>" onsubmit="return confirm('Delete this account?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="panel">
      <div class="panel-head"><h2>Choose an Account Page</h2></div>
      <div class="panel-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
        <?php foreach ($accountCategories as $category): ?>
          <a href="<?= site_url('admin/accounts/' . $category['slug']) ?>" class="panel" style="display:block;margin:0;text-decoration:none;color:inherit">
            <div class="panel-head"><h2><?= esc($category['title']) ?></h2></div>
            <div class="panel-body">
              <strong style="font-size:24px;color:var(--green)"><?= (int) $category['count'] ?></strong>
              <p style="margin:6px 0 0;color:var(--muted)"><?= $category['role_code'] === 'farmer' ? 'View Farmer accounts.' : 'View and manage ' . esc($category['singular']) . ' accounts.' ?></p>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- ACCOUNT MODAL (CREATE / EDIT) -->
<div class="modal-backdrop hidden" id="accountModal">
  <div class="modal-box" style="max-width:540px">
    <div class="modal-head">
      <h2 id="amTitle">Provision Agri-Worker</h2>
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
            <label for="amRoleDisplay">Role</label>
            <input type="text" id="amRoleDisplay" value="Agri-Worker" readonly>
            <input type="hidden" name="role_code" id="amRole" value="ag_worker">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="amEmail">Email *</label>
            <input type="email" name="email" id="amEmail" required>
          </div>
          <div class="form-group">
            <label for="amPhone">Mobile Number</label>
            <input type="tel" name="mobile_number" id="amPhone" placeholder="0917-000-0000" inputmode="tel" pattern="[0-9+() -]*" data-numeric-input="phone">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group" id="amPassWrap">
            <label for="amPass">Initial Password</label>
            <input type="password" name="password" id="amPass" value="password123">
          </div>
        </div>
        <div class="form-group">
          <label for="amBrgy">Barangay</label>
          <select name="barangay_id" id="amBrgy" required>
            <?php foreach ($barangays as $b):
              $hasAgWorker = in_array((int) $b['id'], $occupiedBarangayIds, true);
            ?>
              <option
                value="<?= (int) $b['id'] ?>"
                data-ag-worker-assigned="<?= $hasAgWorker ? '1' : '0' ?>"
                <?= $hasAgWorker ? 'disabled' : '' ?>
              >
                <?= esc($b['barangay_name']) ?><?= $hasAgWorker ? ' — Agri-Worker already assigned' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small id="amBrgyHelp" style="display:block;margin-top:6px;color:var(--muted)" role="status"></small>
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
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary" id="amSaveBtn">Save Account</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openProvisionModal() {
    document.getElementById('amTitle').textContent = 'Provision Agri-Worker';
    document.getElementById('amId').value = '0';
    document.getElementById('amName').value = '';
    document.getElementById('amRole').value = 'ag_worker';
    document.getElementById('amRoleDisplay').value = 'Agri-Worker';
    document.getElementById('amEmail').value = '';
    document.getElementById('amPhone').value = '';
    document.getElementById('amPassWrap').style.display = 'block';
    configureAgWorkerBarangays(null);
    document.getElementById('amMuni').value = 'Isulan';
    document.getElementById('amProv').value = 'Sultan Kudarat';
    openModal('accountModal');
  }

  function openEditAccountModal(a) {
    document.getElementById('amTitle').textContent = 'Edit Account — ' + a.full_name;
    document.getElementById('amId').value = a.id;
    document.getElementById('amName').value = a.full_name;
    document.getElementById('amRole').value = a.role_code;
    document.getElementById('amRoleDisplay').value = a.role_name;
    document.getElementById('amEmail').value = a.email;
    document.getElementById('amPhone').value = a.mobile_number;
    document.getElementById('amPassWrap').style.display = 'none';
    configureAgWorkerBarangays(a.barangay_id);
    document.getElementById('amMuni').value = 'Isulan';
    document.getElementById('amProv').value = 'Sultan Kudarat';
    openModal('accountModal');
  }

  function configureAgWorkerBarangays(currentBarangayId) {
    var select = document.getElementById('amBrgy');
    var options = Array.prototype.slice.call(select.options);
    var availableOptions = [];

    options.forEach(function (option) {
      var isAssigned = option.getAttribute('data-ag-worker-assigned') === '1';
      var isCurrent = currentBarangayId !== null && Number(option.value) === Number(currentBarangayId);
      option.disabled = isAssigned && !isCurrent;
      if (!option.disabled) availableOptions.push(option);
    });

    if (currentBarangayId !== null) {
      select.value = String(currentBarangayId);
    } else if (availableOptions.length > 0) {
      select.value = availableOptions[0].value;
    }

    var help = document.getElementById('amBrgyHelp');
    var saveButton = document.getElementById('amSaveBtn');
    var isCreating = Number(document.getElementById('amId').value) === 0;
    if (isCreating && availableOptions.length === 0) {
      help.textContent = 'All barangays already have an Agri-Worker. No new account can be created.';
      saveButton.disabled = true;
    } else {
      help.textContent = currentBarangayId === null
        ? 'Barangays with an assigned Agri-Worker are unavailable.'
        : 'Barangays assigned to other Agri-Workers are unavailable.';
      saveButton.disabled = false;
    }
  }

  function exportAccountsPDF() {
    var rows = <?= json_encode(array_map(fn ($a) => [
        $a['full_name'],
        $a['user_code'],
        $a['role_name'],
        $a['mobile_number'],
        $a['full_address'],
    ], $accounts)) ?>;
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFillColor(27, 79, 44);
    doc.rect(0, 0, 297, 20, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(13);
    doc.text('A.N.I.H.A.N. — Municipal Accounts Registry', 14, 13);
    doc.autoTable({ startY: 25, head: [['Name', 'Code', 'Role', 'Phone', 'Location']], body: rows, headStyles: { fillColor: [27, 79, 44] } });
    doc.save('ANIHAN_Municipal_Accounts.pdf');
  }
</script>
