<div class="page-wrap">
  <div class="portal-hero hero-agworker">
    <div class="hero-badge">Agri-Worker Pricing Authority</div>
    <h1>Barangay-Based Product Pricing</h1>
    <p>Set regulated product prices for <?= esc($user['barangay_name']) ?>. Crops can be priced per kilogram or sack; livestock is priced by liveweight per kilogram; eggs are priced per tray.</p>
    <div class="quick-actions">
      <button type="button" class="btn" style="background:#f0c060;color:#222;font-weight:800" onclick="openNewPriceModal()">+ Set Barangay Product Price</button>
      <a href="<?= site_url('ag-worker') ?>" class="btn">&larr; My Farmers</a>
    </div>
  </div>

  <!-- FILTERS -->
  <form method="get" action="<?= site_url('ag-worker/pricing') ?>" class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('ag-worker/pricing?type=all&q=' . urlencode($q)) ?>" class="filter-tab <?= $productType === 'all' ? 'active' : '' ?>">All Types</a>
      <a href="<?= site_url('ag-worker/pricing?type=crop&q=' . urlencode($q)) ?>" class="filter-tab <?= $productType === 'crop' ? 'active' : '' ?>">Agricultural Products</a>
      <a href="<?= site_url('ag-worker/pricing?type=livestock&q=' . urlencode($q)) ?>" class="filter-tab <?= $productType === 'livestock' ? 'active' : '' ?>">Livestock</a>
      <a href="<?= site_url('ag-worker/pricing?type=eggs&q=' . urlencode($q)) ?>" class="filter-tab <?= $productType === 'eggs' ? 'active' : '' ?>">Eggs</a>
    </div>
    <input type="hidden" name="type" value="<?= esc($productType) ?>">
    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search product, category, method, date...">
      <button type="submit" class="btn btn-sm btn-primary">Search</button>
    </div>
    <span class="badge badge-pickup" style="margin-left:auto">Assigned Barangay: <?= esc($user['barangay_name']) ?></span>
  </form>

  <div class="panel">
    <div class="panel-head">
      <h2>Barangay Price Schedule (<span data-live-search-count><?= count($prices) ?></span>)</h2>
      <small style="color:var(--muted)">Automatically applied to listings &amp; order totals</small>
    </div>
    <div class="panel-body" style="padding:0">
      <div class="table-wrap">
        <table class="data-table mobile-cards-table">
          <thead>
            <tr>
              <th>Barangay</th>
              <th>Product &amp; Type</th>
              <th>Pricing Method</th>
              <th>Barangay Rate</th>
              <th>Effective Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($prices)): ?>
              <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--muted)">No barangay prices found. Try adjusting your search or product type filter.</td></tr>
            <?php else: ?>
              <?php foreach ($prices as $p): ?>
                <tr>
                  <td data-label="Barangay">
                    <div>
                      <strong><?= esc($p['barangay_name']) ?></strong>
                      <small style="display:block;color:var(--muted);font-size:11px"><?= esc($p['municipality_name']) ?>, <?= esc($p['province_name']) ?></small>
                    </div>
                  </td>
                  <td data-label="Product">
                    <div>
                      <strong><?= esc($p['product_name']) ?></strong>
                      <span class="cat-tag cat-<?= esc($p['product_type']) ?>" style="margin-left:4px"><?= esc(ucfirst($p['product_type'])) ?></span>
                      <small style="display:block;color:var(--muted);font-size:11px"><?= esc($p['category_name']) ?></small>
                    </div>
                  </td>
                  <td data-label="Method"><?= esc(pricing_method_label(resolve_pricing_method($p))) ?></td>
                  <td data-label="Rate">
                    <?php if (resolve_pricing_method($p) === 'per_kg_liveweight'): ?>
                      <strong style="color:var(--green)"><?= format_php((float) $p['unit_price']) ?> / kg</strong>
                      <small style="display:block;color:var(--ink2);font-size:11px">
                        Live animal weight is entered per listing
                      </small>
                    <?php elseif (resolve_pricing_method($p) === 'per_egg'): ?>
                      <?php $trayPrice = ($p['unit_label'] === 'egg') ? (float) $p['unit_price'] * eggs_per_tray() : (float) $p['unit_price']; ?>
                      <strong style="color:var(--green)"><?= format_php($trayPrice) ?> / tray</strong>
                    <?php else: ?>
                      <strong style="color:var(--green)"><?= format_php((float) $p['unit_price']) ?> / <?= esc($p['unit_label']) ?></strong>
                    <?php endif; ?>
                  </td>
                  <td data-label="Effective"><?= esc($p['effective_date']) ?></td>
                  <td data-label="Actions">
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                      <button type="button" class="btn btn-sm btn-secondary" onclick='openEditPriceModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                      <form method="post" action="<?= site_url('ag-worker/pricing/delete/' . $p['id']) ?>" onsubmit="return confirm('Delete this barangay price rule?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                      </form>
                    </div>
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

<!-- SET / EDIT BARANGAY PRICE MODAL -->
<div class="modal-backdrop hidden" id="priceModal">
  <div class="modal-box" style="max-width:540px">
    <div class="modal-head">
      <h2 id="pmTitle">Set Barangay Product Price</h2>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" action="<?= site_url('ag-worker/pricing/save') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="price_id" id="pmId" value="0">
      <div class="modal-body">
        <div class="form-group">
          <label for="pmBarangay">Assigned Barangay</label>
          <input type="text" id="pmBarangay" value="<?= esc($user['barangay_name']) ?>" readonly style="background:var(--cream)">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="pmCategory">Category *</label>
            <select name="category_id" id="pmCategory" required onchange="syncMethodFromCat()">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" data-type="<?= esc($cat['product_type']) ?>" data-method="<?= esc($cat['default_pricing_method']) ?>">
                  <?= esc(ucfirst($cat['product_type'])) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="pmMethod">Pricing Method *</label>
            <select name="pricing_method" id="pmMethod" required onchange="updatePricingFormFields()"></select>
          </div>
        </div>

        <div class="form-group">
          <label for="pmName">Product Name *</label>
          <input type="text" name="product_name" id="pmName" required placeholder="e.g. Kamatis (Diamante Max)">
        </div>

        <div class="form-group">
          <label for="pmPrice" id="pmPriceLbl">Price (PHP) *</label>
          <input type="number" step="0.01" min="0.5" name="unit_price" id="pmPrice" inputmode="decimal" data-numeric-input="decimal" required oninput="updatePricingPreview()">
        </div>

        <div id="pmPreview" style="background:var(--green-soft);border:1px solid #b3d9be;border-radius:8px;padding:10px 14px;font-size:12px;color:var(--green);font-weight:700;margin-bottom:14px">
          Enter unit price to preview automatic calculation.
        </div>

      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Barangay Price</button>
      </div>
    </form>
  </div>
</div>

<script>
  var PRICING_METHODS_BY_TYPE = {
    crop: [
      { value: 'per_kg', label: 'Crop — Per kilogram' },
      { value: 'per_sack', label: 'Crop — Per sack' }
    ],
    livestock: [
      { value: 'per_kg_liveweight', label: 'Livestock — Liveweight per kilogram' }
    ],
    eggs: [
      { value: 'per_egg', label: 'Eggs — Per tray' }
    ]
  };

  function syncMethodFromCat(preferredMethod) {
    var sel = document.getElementById('pmCategory');
    var opt = sel.options[sel.selectedIndex];
    var methodSelect = document.getElementById('pmMethod');
    var methods = opt ? (PRICING_METHODS_BY_TYPE[opt.getAttribute('data-type')] || []) : [];
    var defaultMethod = opt ? opt.getAttribute('data-method') : '';

    methodSelect.innerHTML = '';
    methods.forEach(function (method) {
      var option = document.createElement('option');
      option.value = method.value;
      option.textContent = method.label;
      methodSelect.appendChild(option);
    });

    var selectedMethod = preferredMethod || defaultMethod;
    if (methods.some(function (method) { return method.value === selectedMethod; })) {
      methodSelect.value = selectedMethod;
    }
    updatePricingFormFields();
  }

  function updatePricingFormFields() {
    var method = document.getElementById('pmMethod').value;
    var lbl = document.getElementById('pmPriceLbl');

    if (method === 'per_kg_liveweight') {
      lbl.textContent = 'Price per Kilogram Liveweight (PHP/kg) *';
    } else if (method === 'per_sack') {
      lbl.textContent = 'Price per Sack (PHP/sack) *';
    } else if (method === 'per_egg') {
      lbl.textContent = 'Price per Tray (PHP/tray) *';
    } else {
      lbl.textContent = 'Price per Kilogram (PHP/kg) *';
    }
    updatePricingPreview();
  }

  function updatePricingPreview() {
    var method = document.getElementById('pmMethod').value;
    var price = parseFloat(document.getElementById('pmPrice').value) || 0;
    var el = document.getElementById('pmPreview');

    if (method === 'per_kg_liveweight') {
      el.textContent = 'Livestock Per-Kilo Rate: ₱' + price.toLocaleString('en-PH') + '/kg (Farmer sets livestock weight in kg, and system calculates total price)';
    } else if (method === 'per_egg') {
      el.textContent = 'Eggs Rate: ₱' + price.toLocaleString('en-PH') + ' per tray';
    } else if (method === 'per_sack') {
      el.textContent = 'Agricultural Rate: ₱' + price.toLocaleString('en-PH') + ' per sack';
    } else {
      el.textContent = 'Agricultural Rate: ₱' + price.toLocaleString('en-PH') + ' per kilogram';
    }
  }

  function openNewPriceModal() {
    document.getElementById('pmTitle').textContent = 'Set Barangay Product Price';
    document.getElementById('pmId').value = '0';
    document.getElementById('pmCategory').selectedIndex = 0;
    document.getElementById('pmName').value = '';
    document.getElementById('pmPrice').value = '';
    syncMethodFromCat();
    openModal('priceModal');
  }

  function openEditPriceModal(p) {
    document.getElementById('pmTitle').textContent = 'Edit Barangay Price — ' + p.product_name;
    document.getElementById('pmId').value = p.id;
    document.getElementById('pmCategory').value = p.category_id;
    syncMethodFromCat(p.pricing_method);
    document.getElementById('pmName').value = p.product_name;
    document.getElementById('pmPrice').value = p.pricing_method === 'per_egg' && p.unit_label === 'egg'
      ? Number(p.unit_price) * <?= eggs_per_tray() ?>
      : p.unit_price;
    updatePricingFormFields();
    openModal('priceModal');
  }
</script>
