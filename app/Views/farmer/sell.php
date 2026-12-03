<div class="page-wrap">
  <div class="portal-hero hero-farmer">
    <div class="hero-badge">Farm Inventory &bull; Supplier Pickup Only</div>
    <h1>My Farm Listings &amp; Selling Periods</h1>
    <p>Barangay prices are set by your Agri-Worker for <strong><?= esc($user['barangay_name']) ?></strong>. Set min/max order quantities and selling start/end dates. Expired listings close automatically.</p>
    <div class="quick-actions">
      <button type="button" class="btn" style="background:#f0c060;color:#332200;font-weight:800" onclick="openAddListingModal()">+ Add New Product Listing</button>
      <button type="button" class="btn-pdf" onclick="exportListingsPDF()">&#128196; Export PDF</button>
    </div>
  </div>

  <!-- BARANGAY PRICING REFERENCE BANNER -->
  <div class="panel" style="margin-bottom:20px">
    <div class="panel-head">
      <div>
        <h2>Active Barangay Prices for <?= esc($user['barangay_name']) ?></h2>
        <small style="color:var(--muted);font-size:12px">Set by Barangay Agri-Worker &bull; Automatically applied when you create a listing</small>
      </div>
    </div>
    <div class="panel-body" style="padding:12px 18px;display:flex;gap:10px;flex-wrap:wrap">
      <?php if (empty($barangayPrices)): ?>
        <span style="font-size:13px;color:var(--muted)">No barangay price rules configured yet for <?= esc($user['barangay_name']) ?>. Contact your Agri-Worker to set barangay rates.</span>
      <?php else: ?>
        <?php foreach ($barangayPrices as $bp): ?>
          <div style="background:var(--cream);border:1px solid var(--border);border-radius:10px;padding:8px 12px;font-size:12px">
            <strong><?= esc($bp['product_name']) ?></strong>
            <span class="cat-tag cat-<?= esc($bp['product_type']) ?>" style="margin-left:4px"><?= esc(ucfirst($bp['product_type'])) ?></span>
            <div style="color:var(--green);font-weight:700;margin-top:2px">
              <?php if ($bp['pricing_method'] === 'per_kg_liveweight'): ?>
                <?= format_php((float) $bp['unit_price']) ?> / kg <span style="font-weight:500;color:var(--muted)">(enter weight in kg when listing)</span>
              <?php else: ?>
                <?= format_php((float) $bp['unit_price']) ?> / <?= esc($bp['unit_label']) ?>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- FILTER TABS -->
  <div class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('farmer/sell?type=all') ?>" class="filter-tab <?= $typeFilter === 'all' ? 'active' : '' ?>">All (<?= count($allListings) ?>)</a>
      <a href="<?= site_url('farmer/sell?type=crop') ?>" class="filter-tab <?= $typeFilter === 'crop' ? 'active' : '' ?>">Agricultural Products</a>
      <a href="<?= site_url('farmer/sell?type=livestock') ?>" class="filter-tab <?= $typeFilter === 'livestock' ? 'active' : '' ?>">Livestock</a>
      <a href="<?= site_url('farmer/sell?type=eggs') ?>" class="filter-tab <?= $typeFilter === 'eggs' ? 'active' : '' ?>">Eggs</a>
    </div>
  </div>

  <?php if (empty($listings)): ?>
    <div class="panel" style="padding:48px 20px;text-align:center;color:var(--muted)">
      <h3>No listings under this category</h3>
      <button type="button" class="btn btn-primary" style="margin-top:12px" onclick="openAddListingModal()">+ Add Listing</button>
    </div>
  <?php else: ?>
    <div class="panel">
      <div class="panel-body" style="padding:0">
        <div class="table-wrap">
          <table class="data-table mobile-cards-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Pricing Method &amp; Rate</th>
                <th>Order Limits &amp; Stock</th>
                <th>Selling Period</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($listings as $item): ?>
                <tr>
                  <td data-label="Product">
                    <div style="display:flex;align-items:center;gap:10px">
                      <img src="<?= esc($item['photo_url']) ?>" alt="<?= esc($item['product_name']) ?>" class="order-thumb">
                      <div>
                        <strong><?= esc($item['product_name']) ?></strong>
                        <span class="cat-tag cat-<?= esc($item['product_type']) ?>" style="margin-left:4px"><?= esc(ucfirst($item['product_type'])) ?></span>
                        <small style="display:block;color:var(--muted);font-size:11px"><?= esc($item['pickup_address']) ?></small>
                      </div>
                    </div>
                  </td>
                  <td data-label="Pricing">
                    <div>
                      <strong style="color:var(--green)"><?= format_php((float) $item['display_unit_price']) ?> / <?= esc($item['unit_label']) ?></strong>
                      <?php if ($item['pricing_method'] === 'per_kg_liveweight'): ?>
                        <small style="display:block;color:var(--muted);font-size:11px"><?= number_format((float) $item['livestock_weight_kg'], 1) ?> kg &times; <?= format_php((float) $item['unit_price']) ?>/kg</small>
                      <?php else: ?>
                        <small style="display:block;color:var(--muted);font-size:11px"><?= esc(pricing_method_label($item['pricing_method'])) ?></small>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td data-label="Stock & Limits">
                    <div>
                      <strong><?= (int) $item['available_qty'] ?> / <?= (int) $item['total_qty'] ?> <?= esc($item['unit_label']) ?></strong>
                      <small style="display:block;color:var(--muted);font-size:11px">Min: <?= (int) $item['min_order_qty'] ?> &bull; Max: <?= (int) $item['max_order_qty'] ?></small>
                    </div>
                  </td>
                  <td data-label="Selling Period">
                    <div>
                      <strong><?= esc($item['selling_start_date']) ?></strong>
                      <small style="display:block;color:var(--muted);font-size:11px">to <?= esc($item['selling_end_date']) ?></small>
                    </div>
                  </td>
                  <td data-label="Status">
                    <span class="status-pill status-<?= esc($item['status']) ?>">
                      <?= $item['status'] === 'closed' ? 'Closed (Period Ended)' : esc(ucfirst($item['status'])) ?>
                    </span>
                  </td>
                  <td data-label="Actions">
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                      <button type="button" class="btn btn-sm btn-secondary" onclick='openEditListingModal(<?= json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit / Order Limits</button>
                      <form method="post" action="<?= site_url('farmer/sell/toggle/' . $item['id']) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-ghost"><?= $item['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                      </form>
                      <form method="post" action="<?= site_url('farmer/sell/delete/' . $item['id']) ?>" onsubmit="return confirm('Delete this listing?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- ADD / EDIT LISTING MODAL -->
<div class="modal-backdrop hidden" id="listingModal">
  <div class="modal-box" style="max-width:600px">
    <div class="modal-head">
      <h2 id="lmTitle">Add New Product Listing</h2>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" action="<?= site_url('farmer/sell/save') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="listing_id" id="lmId" value="0">

      <div class="modal-body">
        <?php if (! empty($barangayPrices)): ?>
          <div class="form-group">
            <label for="lmBrgyPrice">Select Barangay-Priced Product (Set by Agri-Worker for <?= esc($user['barangay_name']) ?>)</label>
            <select name="barangay_price_id" id="lmBrgyPrice" onchange="applyBarangayPrice(this.value)">
              <option value="0">-- Custom / Choose Barangay Price Rule --</option>
              <?php foreach ($barangayPrices as $bp): ?>
                <option value="<?= (int) $bp['id'] ?>">
                  <?= esc($bp['product_name']) ?> — <?= format_php((float) $bp['unit_price']) ?>/<?= $bp['pricing_method'] === 'per_kg_liveweight' ? 'kg (farmer sets weight)' : esc($bp['unit_label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-hint">Choosing a barangay rule automatically applies the Agri-Worker's regulated barangay rate.</div>
          </div>
        <?php else: ?>
          <input type="hidden" name="barangay_price_id" value="0">
        <?php endif; ?>

        <div class="form-row">
          <div class="form-group">
            <label for="lmCategory">Category</label>
            <select name="category_id" id="lmCategory" required onchange="onCategoryOrMethodChange()">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" data-type="<?= esc($cat['product_type']) ?>" data-method="<?= esc($cat['default_pricing_method']) ?>">
                  <?= esc(ucfirst($cat['product_type'])) ?> — <?= esc($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="lmMethod">Pricing Method</label>
            <select name="pricing_method" id="lmMethod" required onchange="onPricingMethodChange()">
              <option value="per_kg">Agricultural Product — Price per kg</option>
              <option value="per_sack">Agricultural Product — Price per sack</option>
              <option value="per_kg_liveweight">Livestock — Weight (kg) &times; Price/kg</option>
              <option value="per_egg">Eggs — Price per egg (no weight)</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="lmName">Product Name *</label>
            <input type="text" name="product_name" id="lmName" required placeholder="e.g. Kamatis (Diamante Max)">
          </div>
          <div class="form-group">
            <label for="lmEng">English / Market Name</label>
            <input type="text" name="english_name" id="lmEng" placeholder="e.g. Tomatoes">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="lmUnitPrice" id="lmPriceLbl">Barangay Price per Unit (PHP) *</label>
            <input type="number" step="0.01" min="0.5" name="unit_price" id="lmUnitPrice" required oninput="updateLiveCalcHint()">
          </div>
          <div class="form-group hidden" id="lmWeightGroup">
            <label for="lmWeight">Livestock Weight (kg per head) *</label>
            <input type="number" step="0.1" min="1" name="livestock_weight_kg" id="lmWeight" placeholder="e.g. 380" oninput="updateLiveCalcHint()">
          </div>
        </div>

        <div id="lmLiveCalcBox" style="background:var(--green-soft);border:1px solid #b3d9be;border-radius:8px;padding:10px 14px;font-size:12px;color:var(--green);font-weight:700;margin-bottom:14px">
          Automatic price calculation ready.
        </div>

        <div class="form-group">
          <label for="lmTotal">Total Available Quantity *</label>
          <input type="number" min="1" name="total_qty" id="lmTotal" required value="100" oninput="updateOrderLimitsHint()">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="lmMin">Minimum Order Quantity *</label>
            <input type="number" min="1" name="min_order_qty" id="lmMin" required value="5" placeholder="Min qty" oninput="updateOrderLimitsHint()">
            <div class="form-hint">Lowest quantity a supplier can order</div>
          </div>
          <div class="form-group">
            <label for="lmMax">Maximum Order Quantity *</label>
            <input type="number" min="1" name="max_order_qty" id="lmMax" required value="100" placeholder="Max qty" oninput="updateOrderLimitsHint()">
            <div class="form-hint">Highest quantity per order (up to stock)</div>
          </div>
        </div>
        <div id="lmLimitsHint" style="font-size:12px;color:var(--ink2);background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:8px 12px;margin-bottom:14px">
          Suppliers can order between <strong>5</strong> and <strong>100</strong> units per order.
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="lmStart">Selling Start Date *</label>
            <input type="date" name="selling_start_date" id="lmStart" required value="<?= date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label for="lmEnd">Selling End Date *</label>
            <input type="date" name="selling_end_date" id="lmEnd" required value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
          </div>
        </div>

        <div class="form-group">
          <label for="lmPickup">Farm Gate Pickup Address (Supplier Pickup Only) *</label>
          <input type="text" name="pickup_address" id="lmPickup" required value="<?= esc($user['full_address'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="lmPhoto">Photo URL (optional)</label>
          <input type="url" name="photo_url" id="lmPhoto" placeholder="https://images.unsplash.com/...">
        </div>

        <div class="form-group">
          <label for="lmDetails">Product Details &amp; Notes</label>
          <textarea name="details" id="lmDetails" placeholder="Quality, variety, vaccination status..."></textarea>
        </div>
      </div>

      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Save &amp; Publish Listing</button>
      </div>
    </form>
  </div>
</div>

<script>
  var BRGY_PRICES = <?= json_encode($barangayPrices) ?>;

  function applyBarangayPrice(priceId) {
    var priceEl = document.getElementById('lmUnitPrice');
    var rule = BRGY_PRICES.find(function (p) { return String(p.id) === String(priceId); });
    if (!rule) {
      priceEl.readOnly = false;
      priceEl.style.background = '';
      return;
    }
    document.getElementById('lmCategory').value = rule.category_id;
    document.getElementById('lmMethod').value = rule.pricing_method;
    document.getElementById('lmName').value = rule.product_name;
    document.getElementById('lmEng').value = rule.english_name || '';
    priceEl.value = rule.unit_price;
    priceEl.readOnly = true;
    priceEl.style.background = 'var(--cream)';
    if (rule.pricing_method === 'per_kg_liveweight') {
      document.getElementById('lmWeight').value = '';
    }
    onPricingMethodChange();
    if (rule.pricing_method === 'per_kg_liveweight') {
      document.getElementById('lmWeight').focus();
    }
  }

  function onCategoryOrMethodChange() {
    var sel = document.getElementById('lmCategory');
    var opt = sel.options[sel.selectedIndex];
    if (opt && opt.getAttribute('data-method')) {
      document.getElementById('lmMethod').value = opt.getAttribute('data-method');
    }
    onPricingMethodChange();
  }

  function onPricingMethodChange() {
    var method = document.getElementById('lmMethod').value;
    var wGroup = document.getElementById('lmWeightGroup');
    var wInp = document.getElementById('lmWeight');
    var pLbl = document.getElementById('lmPriceLbl');

    if (method === 'per_kg_liveweight') {
      wGroup.classList.remove('hidden');
      wInp.required = true;
      pLbl.textContent = 'Price per Kilogram Liveweight (PHP/kg) *';
    } else {
      wGroup.classList.add('hidden');
      wInp.required = false;
      wInp.value = '';
      if (method === 'per_sack') pLbl.textContent = 'Barangay Price per Sack (PHP/sack) *';
      else if (method === 'per_egg') pLbl.textContent = 'Barangay Price per Egg (PHP/egg — no weight) *';
      else pLbl.textContent = 'Barangay Price per Kilogram (PHP/kg) *';
    }
    updateLiveCalcHint();
  }

  function updateOrderLimitsHint() {
    var method = document.getElementById('lmMethod').value;
    var unit = method === 'per_sack' ? 'sack(s)' : (method === 'per_kg_liveweight' ? 'head(s)' : (method === 'per_egg' ? 'egg(s)' : 'kg'));
    var totalEl = document.getElementById('lmTotal');
    var minEl = document.getElementById('lmMin');
    var maxEl = document.getElementById('lmMax');
    var total = parseInt(totalEl.value, 10) || 1;
    var minV = parseInt(minEl.value, 10) || 1;
    var maxV = parseInt(maxEl.value, 10) || minV;
    maxEl.min = minV;
    maxEl.max = total;
    minEl.max = total;
    var hintEl = document.getElementById('lmLimitsHint');
    if (hintEl) {
      hintEl.innerHTML = 'Order Limit Rule: Suppliers must order between <strong>' + minV + '</strong> and <strong>' + maxV + ' ' + unit + '</strong> (max available stock: ' + total + ').';
    }
  }

  function updateLiveCalcHint() {
    var method = document.getElementById('lmMethod').value;
    var price = parseFloat(document.getElementById('lmUnitPrice').value) || 0;
    var weight = parseFloat(document.getElementById('lmWeight').value) || 0;
    var totalQty = parseInt(document.getElementById('lmTotal').value, 10) || 1;
    var box = document.getElementById('lmLiveCalcBox');

    if (method === 'per_kg_liveweight') {
      if (weight <= 0) {
        box.textContent = 'Livestock Price: Enter Livestock Weight (kg) above × ₱' + price.toLocaleString('en-PH') + '/kg (set by Agri-Worker) to calculate price.';
      } else {
        var perHead = price * weight;
        var batchTotal = perHead * totalQty;
        box.textContent = 'Livestock Calculated Price: ' + weight + ' kg × ₱' + price.toLocaleString('en-PH') + '/kg = ₱' + perHead.toLocaleString('en-PH') + ' per head (Total batch for ' + totalQty + ' head: ₱' + batchTotal.toLocaleString('en-PH') + ')';
      }
    } else if (method === 'per_egg') {
      box.textContent = 'Eggs Auto-Calculation: Total = Number of eggs ordered × ₱' + price.toLocaleString('en-PH') + '/egg (no weight required)';
    } else if (method === 'per_sack') {
      box.textContent = 'Agricultural Auto-Calculation: Total = Sacks ordered × ₱' + price.toLocaleString('en-PH') + '/sack';
    } else {
      box.textContent = 'Agricultural Auto-Calculation: Total = Kilograms ordered × ₱' + price.toLocaleString('en-PH') + '/kg';
    }
    updateOrderLimitsHint();
  }

  function openAddListingModal() {
    document.getElementById('lmTitle').textContent = 'Add New Product Listing';
    document.getElementById('lmId').value = '0';
    if (document.getElementById('lmBrgyPrice')) document.getElementById('lmBrgyPrice').value = '0';
    document.getElementById('lmName').value = '';
    document.getElementById('lmEng').value = '';
    var priceEl = document.getElementById('lmUnitPrice');
    priceEl.value = '';
    priceEl.readOnly = false;
    priceEl.style.background = '';
    document.getElementById('lmWeight').value = '';
    document.getElementById('lmTotal').value = '100';
    document.getElementById('lmMin').value = '5';
    document.getElementById('lmMax').value = '100';
    document.getElementById('lmStart').value = '<?= date('Y-m-d') ?>';
    document.getElementById('lmEnd').value = '<?= date('Y-m-d', strtotime('+14 days')) ?>';
    onPricingMethodChange();
    updateOrderLimitsHint();
    openModal('listingModal');
  }

  function openEditListingModal(item) {
    document.getElementById('lmTitle').textContent = 'Edit Listing — ' + item.product_name;
    document.getElementById('lmId').value = item.id;
    if (document.getElementById('lmBrgyPrice')) document.getElementById('lmBrgyPrice').value = item.barangay_price_id || '0';
    document.getElementById('lmCategory').value = item.category_id;
    document.getElementById('lmMethod').value = item.pricing_method;
    document.getElementById('lmName').value = item.product_name;
    document.getElementById('lmEng').value = item.english_name || '';
    var priceEl = document.getElementById('lmUnitPrice');
    priceEl.value = item.unit_price;
    priceEl.readOnly = Boolean(item.barangay_price_id);
    priceEl.style.background = item.barangay_price_id ? 'var(--cream)' : '';
    document.getElementById('lmWeight').value = item.livestock_weight_kg || '';
    document.getElementById('lmTotal').value = item.total_qty;
    document.getElementById('lmMin').value = item.min_order_qty;
    document.getElementById('lmMax').value = item.max_order_qty;
    document.getElementById('lmStart').value = item.selling_start_date;
    document.getElementById('lmEnd').value = item.selling_end_date;
    document.getElementById('lmPickup').value = item.pickup_address;
    document.getElementById('lmPhoto').value = item.photo_url || '';
    document.getElementById('lmDetails').value = item.details || '';
    onPricingMethodChange();
    updateOrderLimitsHint();
    openModal('listingModal');
  }

  function exportListingsPDF() {
    var rows = <?= json_encode(array_map(fn ($l) => [
        $l['product_name'],
        ucfirst($l['product_type']),
        format_php((float) $l['display_unit_price']) . '/' . $l['unit_label'],
        $l['available_qty'] . '/' . $l['total_qty'],
        $l['min_order_qty'] . '-' . $l['max_order_qty'],
        $l['selling_start_date'] . ' to ' . $l['selling_end_date'],
        ucfirst($l['status']),
    ], $listings)) ?>;
    if (!rows.length) { showToast('No listings to export.', 'error'); return; }
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFillColor(26, 77, 43);
    doc.rect(0, 0, 297, 20, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(13);
    doc.text('A.N.I.H.A.N. — Farmer Listings Report', 14, 13);
    doc.autoTable({ startY: 25, head: [['Product', 'Type', 'Rate', 'Stock', 'Min-Max', 'Selling Period', 'Status']], body: rows, headStyles: { fillColor: [26, 77, 43] } });
    doc.save('ANIHAN_Farmer_Listings.pdf');
  }
</script>
