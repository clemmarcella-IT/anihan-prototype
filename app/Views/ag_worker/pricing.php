<div class="page-wrap">
  <div class="portal-hero hero-agworker">
    <div class="hero-badge">Agri-Worker Pricing Authority</div>
    <h1>Barangay-Based Product Pricing</h1>
    <p>Set regulated product prices per barangay. Agricultural products use price per kg or sack; livestock uses liveweight (kg) &times; price/kg; eggs use price per egg without weight measurement.</p>
    <div class="quick-actions">
      <button type="button" class="btn" style="background:#f0c060;color:#222;font-weight:800" onclick="openNewPriceModal()">+ Set Barangay Product Price</button>
      <a href="<?= site_url('ag-worker') ?>" class="btn">&larr; My Farmers</a>
    </div>
  </div>

  <!-- FILTERS -->
  <form method="get" action="<?= site_url('ag-worker/pricing') ?>" class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('ag-worker/pricing?barangay_id=' . $barangayId . '&type=all') ?>" class="filter-tab <?= $productType === 'all' ? 'active' : '' ?>">All Types</a>
      <a href="<?= site_url('ag-worker/pricing?barangay_id=' . $barangayId . '&type=crop') ?>" class="filter-tab <?= $productType === 'crop' ? 'active' : '' ?>">Agricultural Products</a>
      <a href="<?= site_url('ag-worker/pricing?barangay_id=' . $barangayId . '&type=livestock') ?>" class="filter-tab <?= $productType === 'livestock' ? 'active' : '' ?>">Livestock</a>
      <a href="<?= site_url('ag-worker/pricing?barangay_id=' . $barangayId . '&type=eggs') ?>" class="filter-tab <?= $productType === 'eggs' ? 'active' : '' ?>">Eggs</a>
    </div>
    <input type="hidden" name="type" value="<?= esc($productType) ?>">
    <select name="barangay_id" onchange="this.form.submit()" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:13px;background:#fff;margin-left:auto">
      <option value="0">All Barangays</option>
      <?php foreach ($barangays as $b): ?>
        <option value="<?= (int) $b['id'] ?>" <?= (int) $barangayId === (int) $b['id'] ? 'selected' : '' ?>>
          <?= esc($b['barangay_name']) ?> (<?= esc($b['municipality_name']) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </form>

  <div class="panel">
    <div class="panel-head">
      <h2>Barangay Price Schedule (<?= count($prices) ?>)</h2>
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
              <th>Set Price / Weight</th>
              <th>Effective Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($prices)): ?>
              <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--muted)">No barangay prices configured for this filter.</td></tr>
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
                      <small style="display:block;color:var(--muted);font-size:11px"><?= esc($p['english_name'] ?? $p['category_name']) ?></small>
                    </div>
                  </td>
                  <td data-label="Method"><?= esc(pricing_method_label($p['pricing_method'])) ?></td>
                  <td data-label="Rate">
                    <?php if ($p['pricing_method'] === 'per_kg_liveweight'): ?>
                      <strong style="color:var(--green)"><?= format_php((float) $p['unit_price']) ?> / kg</strong>
                      <small style="display:block;color:var(--ink2);font-size:11px">
                        Weight: <?= number_format((float) $p['default_weight_kg'], 1) ?> kg &rarr; <?= format_php((float) $p['unit_price'] * (float) $p['default_weight_kg']) ?>/head
                      </small>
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
          <label for="pmBarangay">Barangay *</label>
          <select name="barangay_id" id="pmBarangay" required>
            <?php foreach ($barangays as $b): ?>
              <option value="<?= (int) $b['id'] ?>"><?= esc($b['barangay_name']) ?> (<?= esc($b['municipality_name']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="pmCategory">Category *</label>
            <select name="category_id" id="pmCategory" required onchange="syncMethodFromCat()">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" data-method="<?= esc($cat['default_pricing_method']) ?>">
                  <?= esc(ucfirst($cat['product_type'])) ?> — <?= esc($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="pmMethod">Pricing Method *</label>
            <select name="pricing_method" id="pmMethod" required onchange="updatePricingFormFields()">
              <option value="per_kg">Agricultural Product (Per kg)</option>
              <option value="per_sack">Agricultural Product (Per sack)</option>
              <option value="per_kg_liveweight">Livestock (Weight kg &times; Price/kg)</option>
              <option value="per_egg">Eggs (Per egg — no weight)</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="pmName">Product Name *</label>
            <input type="text" name="product_name" id="pmName" required placeholder="e.g. Kamatis (Diamante Max)">
          </div>
          <div class="form-group">
            <label for="pmEng">English Name</label>
            <input type="text" name="english_name" id="pmEng" placeholder="e.g. Tomatoes">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="pmPrice" id="pmPriceLbl">Price (PHP) *</label>
            <input type="number" step="0.01" min="0.5" name="unit_price" id="pmPrice" required oninput="updatePricingPreview()">
          </div>
          <div class="form-group hidden" id="pmWeightWrap">
            <label for="pmWeight">Livestock Weight (kg) *</label>
            <input type="number" step="0.1" min="1" name="default_weight_kg" id="pmWeight" placeholder="e.g. 380" oninput="updatePricingPreview()">
          </div>
        </div>

        <div id="pmPreview" style="background:var(--green-soft);border:1px solid #b3d9be;border-radius:8px;padding:10px 14px;font-size:12px;color:var(--green);font-weight:700;margin-bottom:14px">
          Enter unit price to preview automatic calculation.
        </div>

        <div class="form-group">
          <label for="pmDate">Effective Date *</label>
          <input type="date" name="effective_date" id="pmDate" required value="<?= date('Y-m-d') ?>">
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
  function syncMethodFromCat() {
    var sel = document.getElementById('pmCategory');
    var opt = sel.options[sel.selectedIndex];
    if (opt && opt.getAttribute('data-method')) {
      document.getElementById('pmMethod').value = opt.getAttribute('data-method');
    }
    updatePricingFormFields();
  }

  function updatePricingFormFields() {
    var method = document.getElementById('pmMethod').value;
    var wWrap = document.getElementById('pmWeightWrap');
    var wInp = document.getElementById('pmWeight');
    var lbl = document.getElementById('pmPriceLbl');

    if (method === 'per_kg_liveweight') {
      wWrap.classList.remove('hidden');
      wInp.required = true;
      lbl.textContent = 'Price per Kilogram Liveweight (PHP/kg) *';
    } else {
      wWrap.classList.add('hidden');
      wInp.required = false;
      wInp.value = '';
      if (method === 'per_sack') lbl.textContent = 'Price per Sack (PHP/sack) *';
      else if (method === 'per_egg') lbl.textContent = 'Price per Egg (PHP/egg) *';
      else lbl.textContent = 'Price per Kilogram (PHP/kg) *';
    }
    updatePricingPreview();
  }

  function updatePricingPreview() {
    var method = document.getElementById('pmMethod').value;
    var price = parseFloat(document.getElementById('pmPrice').value) || 0;
    var weight = parseFloat(document.getElementById('pmWeight').value) || 0;
    var el = document.getElementById('pmPreview');

    if (method === 'per_kg_liveweight') {
      el.textContent = 'Livestock Total per Head = ' + weight + ' kg × ₱' + price.toLocaleString('en-PH') + '/kg = ₱' + (weight * price).toLocaleString('en-PH');
    } else if (method === 'per_egg') {
      el.textContent = 'Eggs Rate: ₱' + price.toLocaleString('en-PH') + ' per egg (weight not required)';
    } else if (method === 'per_sack') {
      el.textContent = 'Agricultural Rate: ₱' + price.toLocaleString('en-PH') + ' per sack';
    } else {
      el.textContent = 'Agricultural Rate: ₱' + price.toLocaleString('en-PH') + ' per kilogram';
    }
  }

  function openNewPriceModal() {
    document.getElementById('pmTitle').textContent = 'Set Barangay Product Price';
    document.getElementById('pmId').value = '0';
    document.getElementById('pmName').value = '';
    document.getElementById('pmEng').value = '';
    document.getElementById('pmPrice').value = '';
    document.getElementById('pmWeight').value = '';
    document.getElementById('pmDate').value = '<?= date('Y-m-d') ?>';
    updatePricingFormFields();
    openModal('priceModal');
  }

  function openEditPriceModal(p) {
    document.getElementById('pmTitle').textContent = 'Edit Barangay Price — ' + p.product_name;
    document.getElementById('pmId').value = p.id;
    document.getElementById('pmBarangay').value = p.barangay_id;
    document.getElementById('pmCategory').value = p.category_id;
    document.getElementById('pmMethod').value = p.pricing_method;
    document.getElementById('pmName').value = p.product_name;
    document.getElementById('pmEng').value = p.english_name || '';
    document.getElementById('pmPrice').value = p.unit_price;
    document.getElementById('pmWeight').value = p.default_weight_kg || '';
    document.getElementById('pmDate').value = p.effective_date;
    updatePricingFormFields();
    openModal('priceModal');
  }
</script>
