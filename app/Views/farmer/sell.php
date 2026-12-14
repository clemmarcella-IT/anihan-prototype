<div class="page-wrap">
  <div class="portal-hero hero-farmer">
    <div class="hero-badge">Farm Inventory &bull; Customer Pickup Only</div>
    <h1>My Farm Listings &amp; Selling Periods</h1>
    <p>Barangay prices are set by your Agri-Worker for <strong><?= esc($user['barangay_name']) ?></strong>. Set order limits for crops and eggs, and selling start/end dates. Livestock orders are limited by available head count. Expired listings close automatically.</p>
    <div class="quick-actions">
      <?php if (! empty($barangayPrices)): ?>
        <button type="button" class="btn" style="background:#f0c060;color:#332200;font-weight:800" onclick="openAddListingModal()">+ Add New Product Listing</button>
      <?php else: ?>
        <button type="button" class="btn" style="background:#eee;color:#666" disabled title="Ask your Agri-Worker to set a barangay price first">No Barangay Price Set</button>
      <?php endif; ?>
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
    <div class="panel-body" style="padding:0">
      <?php if (empty($barangayPrices)): ?>
        <div style="padding:12px 18px;font-size:13px;color:var(--muted)">No barangay price rules configured yet for <?= esc($user['barangay_name']) ?>. Contact your Agri-Worker to set barangay rates.</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table mobile-cards-table">
            <thead>
              <tr><th>Product</th><th>Type</th><th>Pricing Method</th><th>Barangay Price</th></tr>
            </thead>
            <tbody>
              <?php foreach ($barangayPrices as $bp): ?>
                <?php $bpMethod = resolve_pricing_method($bp); ?>
                <tr>
                  <td data-label="Product"><strong><?= esc($bp['product_name']) ?></strong></td>
                  <td data-label="Type"><span class="cat-tag cat-<?= esc($bp['product_type']) ?>"><?= esc(ucfirst($bp['product_type'])) ?></span></td>
                  <td data-label="Pricing Method"><?= esc(pricing_method_label($bpMethod)) ?></td>
                  <td data-label="Barangay Price">
                    <strong style="color:var(--green)">
                      <?php if ($bpMethod === 'per_kg_liveweight'): ?>
                        <?= format_php((float) $bp['unit_price']) ?> / kg
                      <?php elseif ($bpMethod === 'per_egg'): ?>
                        <?= format_php($bp['unit_label'] === 'egg' ? (float) $bp['unit_price'] * eggs_per_tray() : (float) $bp['unit_price']) ?> / tray
                      <?php else: ?>
                        <?= format_php((float) $bp['unit_price']) ?> / <?= esc($bp['unit_label']) ?>
                      <?php endif; ?>
                    </strong>
                    <?php if ($bpMethod === 'per_kg_liveweight'): ?>
                      <small style="display:block;color:var(--muted)">(enter weight in kg when listing)</small>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- FILTER TABS -->
  <div class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('farmer/sell?listing_state=current&type=' . urlencode($typeFilter)) ?>" class="filter-tab <?= $listingStateFilter === 'current' ? 'active' : '' ?>">Current Listings</a>
      <a href="<?= site_url('farmer/sell?listing_state=recent&type=' . urlencode($typeFilter)) ?>" class="filter-tab <?= $listingStateFilter === 'recent' ? 'active' : '' ?>">Recent (<?= (int) $recentCount ?>)</a>
    </div>
  </div>
  <div class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('farmer/sell?listing_state=' . urlencode($listingStateFilter) . '&type=all') ?>" class="filter-tab <?= $typeFilter === 'all' ? 'active' : '' ?>">All (<?= count($allListings) ?>)</a>
      <a href="<?= site_url('farmer/sell?listing_state=' . urlencode($listingStateFilter) . '&type=crop') ?>" class="filter-tab <?= $typeFilter === 'crop' ? 'active' : '' ?>">Agricultural Products</a>
      <a href="<?= site_url('farmer/sell?listing_state=' . urlencode($listingStateFilter) . '&type=livestock') ?>" class="filter-tab <?= $typeFilter === 'livestock' ? 'active' : '' ?>">Livestock</a>
      <a href="<?= site_url('farmer/sell?listing_state=' . urlencode($listingStateFilter) . '&type=eggs') ?>" class="filter-tab <?= $typeFilter === 'eggs' ? 'active' : '' ?>">Eggs</a>
    </div>
  </div>

  <?php if (empty($listings)): ?>
    <div class="panel" style="padding:48px 20px;text-align:center;color:var(--muted)">
      <h3><?= $listingStateFilter === 'recent' ? 'No recent listings' : 'No listings under this category' ?></h3>
      <?php if ($listingStateFilter === 'current'): ?>
        <button type="button" class="btn btn-primary" style="margin-top:12px" onclick="openAddListingModal()">+ Add Listing</button>
      <?php endif; ?>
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
              <?php foreach ($listings as $item):
                $hasOrdersInProgress = (int) ($item['in_progress_order_count'] ?? 0) > 0;
                $displayStock = min(
                    (int) $item['total_qty'],
                    (int) $item['available_qty'] + (int) ($item['pending_order_qty'] ?? 0)
                );
              ?>
                <tr>
                  <td data-label="Product">
                    <div style="display:flex;align-items:center;gap:10px">
                      <img src="<?= esc($item['photo_url']) ?>" alt="<?= esc($item['product_name']) ?>" class="order-thumb" data-photo-gallery="<?= esc(json_encode($item['photo_urls'] ?? [$item['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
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
                      <?php if (resolve_pricing_method($item) === 'per_kg_liveweight'): ?>
                        <small style="display:block;color:var(--muted);font-size:11px"><?= number_format((float) $item['livestock_weight_kg'], 1) ?> kg &times; <?= format_php((float) $item['unit_price']) ?>/kg</small>
                      <?php else: ?>
                        <small style="display:block;color:var(--muted);font-size:11px"><?= esc(pricing_method_label(resolve_pricing_method($item))) ?></small>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td data-label="Stock & Limits">
                    <div>
                      <strong><?= $displayStock ?> / <?= (int) $item['total_qty'] ?> <?= esc($item['unit_label']) ?></strong>
                      <?php if ($hasOrdersInProgress): ?>
                        <small style="display:block;color:#9a6700;font-weight:700">Reserved stock is pending farmer/customer transaction completion.</small>
                      <?php endif; ?>
                      <?php if ($item['pricing_method'] !== 'per_kg_liveweight'): ?>
                        <small style="display:block;color:var(--muted);font-size:11px">Min: <?= (int) $item['min_order_qty'] ?> &bull; Max: <?= (int) $item['max_order_qty'] ?></small>
                      <?php else: ?>
                        <small style="display:block;color:var(--muted);font-size:11px">Order by head; up to available stock</small>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td data-label="Selling Period">
                    <div>
                      <strong><?= esc($item['selling_start_date']) ?></strong>
                      <small style="display:block;color:var(--muted);font-size:11px">to <?= esc($item['selling_end_date']) ?></small>
                    </div>
                  </td>
                  <td data-label="Status">
                    <?php
                    $isExpiredListing = $item['selling_end_date'] < date('Y-m-d');
                    $isOutOfStock = (int) $item['available_qty'] <= 0;
                    $statusClass = $hasOrdersInProgress
                        ? 'pending'
                        : (($isExpiredListing || $isOutOfStock) ? 'closed' : $item['status']);
                    $statusLabel = $hasOrdersInProgress
                        ? 'Pending'
                        : ($isExpiredListing
                            ? 'Ended'
                            : ($isOutOfStock ? 'Out of Stock' : ($item['status'] === 'closed' ? 'Closed (Period Ended)' : ucfirst($item['status']))));
                    ?>
                    <span class="status-pill status-<?= esc($statusClass) ?>"><?= esc($statusLabel) ?></span>
                  </td>
                  <td data-label="Actions">
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                      <?php if ($item['status'] === 'active'): ?>
                        <button type="button" class="btn btn-sm btn-secondary" onclick='openEditListingModal(<?= json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit / Order Limits</button>
                        <form method="post" action="<?= site_url('farmer/sell/delete/' . $item['id']) ?>" onsubmit="return confirm('Delete this listing?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                      <?php else: ?>
                        <span style="color:var(--muted)">—</span>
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
  <?php endif; ?>
</div>

<!-- ADD / EDIT LISTING MODAL -->
<div class="modal-backdrop hidden" id="listingModal">
  <div class="modal-box" style="max-width:600px">
    <div class="modal-head">
      <h2 id="lmTitle">Add New Product Listing</h2>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" action="<?= site_url('farmer/sell/save') ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="listing_id" id="lmId" value="0">

      <div class="modal-body">
        <div class="form-group">
          <label for="lmBrgyPrice">Select Product &amp; Pricing Method (Set by Agri-Worker for <?= esc($user['barangay_name']) ?>) *</label>
          <select name="barangay_price_id" id="lmBrgyPrice" required onchange="applyBarangayPrice(this.value)">
            <option value="" disabled selected>-- Choose a barangay price --</option>
            <?php foreach ($barangayPrices as $bp): ?>
              <?php $bpMethod = resolve_pricing_method($bp); ?>
              <?php $bpMethodLabel = match ($bpMethod) {
                  'per_kg' => 'Crop — per kilogram',
                  'per_sack' => 'Crop — per sack',
                  'per_kg_liveweight' => 'Livestock — liveweight per kilogram',
                  'per_egg' => 'Eggs — per tray',
                  default => 'Pricing method unavailable',
              }; ?>
              <option value="<?= (int) $bp['id'] ?>">
              <?= esc($bp['product_name']) ?> — <?= esc($bpMethodLabel) ?> — <?= format_php($bpMethod === 'per_egg' && $bp['unit_label'] === 'egg' ? (float) $bp['unit_price'] * eggs_per_tray() : (float) $bp['unit_price']) ?>/<?= $bpMethod === 'per_kg_liveweight' ? 'kg liveweight' : ($bpMethod === 'per_egg' ? 'tray' : esc($bp['unit_label'])) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (empty($barangayPrices)): ?>
            <div class="form-hint">No active prices are set. Ask your Agri-Worker to set a barangay rate before creating a listing.</div>
          <?php else: ?>
            <div class="form-hint">The Agri-Worker sets the product, pricing method, and rate. You can set your available quantity and order limits.</div>
          <?php endif; ?>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="lmCategory">Category</label>
            <select id="lmCategory" disabled>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" data-type="<?= esc($cat['product_type']) ?>" data-method="<?= esc($cat['default_pricing_method']) ?>">
                  <?= esc(ucfirst($cat['product_type'])) ?> — <?= esc($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Pricing Method</label>
            <div id="lmMethodSummary" class="form-hint" aria-live="polite" style="min-height:42px;padding:12px;background:var(--cream);border:1px solid var(--border);border-radius:8px;color:var(--ink);font-weight:700">
              Choose a barangay-priced product to see its pricing method.
            </div>
            <input type="hidden" id="lmMethod">
          </div>
        </div>

        <div class="form-group">
          <label for="lmName">Product Name (set by barangay)</label>
          <input type="text" id="lmName" readonly style="background:var(--cream)">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="lmUnitPrice" id="lmPriceLbl">Barangay Price per Unit (PHP)</label>
            <input type="number" id="lmUnitPrice" readonly required style="background:var(--cream)" oninput="updateLiveCalcHint()">
          </div>
          <div class="form-group hidden" id="lmWeightGroup">
            <label for="lmWeight">Livestock Weight (kg per head) *</label>
            <input type="number" step="0.1" min="1" name="livestock_weight_kg" id="lmWeight" inputmode="decimal" data-numeric-input="decimal" placeholder="e.g. 380" oninput="updateLiveCalcHint()">
          </div>
        </div>

        <div id="lmLiveCalcBox" style="background:var(--green-soft);border:1px solid #b3d9be;border-radius:8px;padding:10px 14px;font-size:12px;color:var(--green);font-weight:700;margin-bottom:14px">
          Automatic price calculation ready.
        </div>

        <div class="form-group">
          <label for="lmTotal" id="lmTotalLbl">Total Available Quantity *</label>
          <input type="number" min="1" step="1" name="total_qty" id="lmTotal" inputmode="numeric" data-numeric-input="integer" required value="100" oninput="updateOrderLimitsHint()">
        </div>

        <div class="form-row">
          <div class="form-group" id="lmMinGroup">
            <label for="lmMin" id="lmMinLbl">Minimum Order Quantity *</label>
            <input type="number" min="1" step="1" name="min_order_qty" id="lmMin" inputmode="numeric" data-numeric-input="integer" required value="5" placeholder="Min qty" oninput="updateOrderLimitsHint()">
            <div class="form-hint">Lowest quantity a customer can order</div>
          </div>
          <div class="form-group" id="lmMaxGroup">
            <label for="lmMax" id="lmMaxLbl">Maximum Order Quantity *</label>
            <input type="number" min="1" step="1" name="max_order_qty" id="lmMax" inputmode="numeric" data-numeric-input="integer" required value="100" placeholder="Max qty" oninput="updateOrderLimitsHint()">
            <div class="form-hint">Highest quantity per order (up to stock)</div>
          </div>
        </div>
        <div id="lmLimitsHint" style="font-size:12px;color:var(--ink2);background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:8px 12px;margin-bottom:14px">
          Customers can order between <strong>5</strong> and <strong>100</strong> units per order.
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
          <label for="lmPickup">Farm Gate Pickup Address (Customer Pickup Only) *</label>
          <input type="text" name="pickup_address" id="lmPickup" required value="<?= esc($user['full_address'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="lmPhotos">Product Photos (1–3, JPG/PNG/WebP, up to 2 MB each) *</label>
          <input type="file" name="product_photos[]" id="lmPhotos" accept="image/jpeg,image/png,image/webp" multiple required onchange="previewProductPhotos(this)">
          <div class="form-hint" id="lmPhotoHint">Upload at least one clear photo of the product. Existing photos are kept when editing without selecting new ones.</div>
          <div id="lmPhotoPreview" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px"></div>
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
  var EXISTING_LISTING_PRICE_RULE = null;
  var EXISTING_PRODUCT_PHOTOS = [];

  function resolvePricingMethod(rule) {
    var method = rule.pricing_method;
    if (method === 'per_tray') return 'per_egg';
    if (['per_kg', 'per_sack', 'per_kg_liveweight', 'per_egg'].indexOf(method) !== -1) return method;
    if (rule.product_type === 'eggs') return 'per_egg';
    if (rule.product_type === 'livestock') return 'per_kg_liveweight';
    if (rule.product_type === 'crop') return rule.unit_label === 'sack' ? 'per_sack' : 'per_kg';
    return '';
  }

  function applyBarangayPrice(priceId) {
    var priceEl = document.getElementById('lmUnitPrice');
    var rule = BRGY_PRICES.find(function (p) { return String(p.id) === String(priceId); });
    if (!rule && EXISTING_LISTING_PRICE_RULE && String(EXISTING_LISTING_PRICE_RULE.id) === String(priceId)) {
      rule = EXISTING_LISTING_PRICE_RULE;
    }
    if (!rule) {
      document.getElementById('lmCategory').selectedIndex = 0;
      document.getElementById('lmMethod').value = '';
      document.getElementById('lmName').value = '';
      priceEl.value = '';
      priceEl.readOnly = true;
      priceEl.style.background = 'var(--cream)';
      onPricingMethodChange();
      return;
    }
    var method = resolvePricingMethod(rule);
    document.getElementById('lmCategory').value = rule.category_id;
    document.getElementById('lmMethod').value = method;
    document.getElementById('lmName').value = rule.product_name;
    priceEl.value = method === 'per_egg' && rule.unit_label === 'egg'
      ? Number(rule.unit_price) * <?= eggs_per_tray() ?>
      : rule.unit_price;
    priceEl.readOnly = true;
    priceEl.style.background = 'var(--cream)';
    if (method === 'per_kg_liveweight') {
      document.getElementById('lmWeight').value = '';
    }
    onPricingMethodChange();
    if (method === 'per_kg_liveweight') {
      document.getElementById('lmWeight').focus();
    }
  }

  function onPricingMethodChange() {
    var method = document.getElementById('lmMethod').value;
    var wGroup = document.getElementById('lmWeightGroup');
    var wInp = document.getElementById('lmWeight');
    var pLbl = document.getElementById('lmPriceLbl');
    var methodSummary = document.getElementById('lmMethodSummary');
    var methodLabels = {
      per_kg: 'Crop — price per kilogram',
      per_sack: 'Crop — price per sack',
      per_kg_liveweight: 'Livestock — live animal weight, priced per kilogram',
      per_egg: 'Eggs — price per tray'
    };
    methodSummary.textContent = methodLabels[method] || 'Choose a barangay-priced product to see its pricing method.';

    if (! method) {
      wGroup.classList.add('hidden');
      wInp.required = false;
      wInp.value = '';
      pLbl.textContent = 'Barangay Price per Unit (PHP)';
    } else if (method === 'per_kg_liveweight') {
      wGroup.classList.remove('hidden');
      wInp.required = true;
      pLbl.textContent = 'Price per Kilogram Liveweight (PHP/kg) *';
    } else {
      wGroup.classList.add('hidden');
      wInp.required = false;
      wInp.value = '';
      if (method === 'per_sack') pLbl.textContent = 'Barangay Price per Sack (PHP/sack) *';
      else if (method === 'per_egg') pLbl.textContent = 'Barangay Price per Tray (PHP/tray) *';
      else pLbl.textContent = 'Barangay Price per Kilogram (PHP/kg) *';
    }
    updateLiveCalcHint();
  }

  function updateOrderLimitsHint() {
    var method = document.getElementById('lmMethod').value;
    var isLivestock = method === 'per_kg_liveweight';
    var unit = !method ? '' : (method === 'per_sack' ? 'sacks' : (method === 'per_egg' ? 'trays' : (isLivestock ? 'animals' : 'kg')));
    var unitSuffix = unit ? ' (' + unit + ')' : '';
    var orderUnit = unit || 'units';
    var totalEl = document.getElementById('lmTotal');
    var minEl = document.getElementById('lmMin');
    var maxEl = document.getElementById('lmMax');
    var minGroup = document.getElementById('lmMinGroup');
    var maxGroup = document.getElementById('lmMaxGroup');
    var total = parseInt(totalEl.value, 10) || 1;
    var minV = parseInt(minEl.value, 10) || 1;
    var maxV = parseInt(maxEl.value, 10) || minV;
    document.getElementById('lmTotalLbl').textContent = 'Total Available Quantity' + unitSuffix + ' *';
    minGroup.classList.toggle('hidden', isLivestock);
    maxGroup.classList.toggle('hidden', isLivestock);
    document.getElementById('lmLimitsHint').classList.toggle('hidden', isLivestock);
    minEl.disabled = isLivestock;
    maxEl.disabled = isLivestock;
    minEl.required = !isLivestock;
    maxEl.required = !isLivestock;
    document.getElementById('lmMinLbl').textContent = 'Minimum Order Quantity' + unitSuffix + ' *';
    document.getElementById('lmMaxLbl').textContent = 'Maximum Order Quantity' + unitSuffix + ' *';
    maxEl.min = minV;
    maxEl.max = total;
    minEl.max = total;
    var hintEl = document.getElementById('lmLimitsHint');
    if (hintEl) {
      hintEl.innerHTML = 'Order Limit Rule: Customers must order between <strong>' + minV + '</strong> and <strong>' + maxV + ' ' + orderUnit + '</strong> (max available stock: ' + total + ').';
    }
  }

  function updateLiveCalcHint() {
    var method = document.getElementById('lmMethod').value;
    var price = parseFloat(document.getElementById('lmUnitPrice').value) || 0;
    var weight = parseFloat(document.getElementById('lmWeight').value) || 0;
    var totalQty = parseInt(document.getElementById('lmTotal').value, 10) || 1;
    var box = document.getElementById('lmLiveCalcBox');

    if (! method) {
      box.textContent = 'Select a barangay-priced product to see its pricing method, quantity unit, and automatic calculation.';
    } else if (method === 'per_kg_liveweight') {
      if (weight <= 0) {
        box.textContent = 'Livestock Price: Enter Livestock Weight (kg) above × ₱' + price.toLocaleString('en-PH') + '/kg (set by Agri-Worker) to calculate price.';
      } else {
        var perHead = price * weight;
        var batchTotal = perHead * totalQty;
        box.textContent = 'Livestock Calculated Price: ' + weight + ' kg × ₱' + price.toLocaleString('en-PH') + '/kg = ₱' + perHead.toLocaleString('en-PH') + ' per animal (Total batch for ' + totalQty + ' animals: ₱' + batchTotal.toLocaleString('en-PH') + ')';
      }
    } else if (method === 'per_egg') {
      box.textContent = 'Eggs are priced per tray: ₱' + price.toLocaleString('en-PH') + ' per tray.';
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
    document.querySelectorAll('#lmBrgyPrice option[data-archived-price]').forEach(function (option) {
      option.remove();
    });
    EXISTING_LISTING_PRICE_RULE = null;
    document.getElementById('lmBrgyPrice').value = '';
    applyBarangayPrice('');
    document.getElementById('lmWeight').value = '';
    document.getElementById('lmTotal').value = '100';
    document.getElementById('lmMin').value = '5';
    document.getElementById('lmMax').value = '100';
    document.getElementById('lmStart').value = '<?= date('Y-m-d') ?>';
    document.getElementById('lmEnd').value = '<?= date('Y-m-d', strtotime('+14 days')) ?>';
    document.getElementById('lmPhotos').value = '';
    document.getElementById('lmPhotos').required = true;
    document.getElementById('lmPhotoPreview').innerHTML = '';
    EXISTING_PRODUCT_PHOTOS = [];
    document.getElementById('lmPhotoHint').textContent = 'Upload at least one clear photo of the product. Existing photos are kept when editing without selecting new ones.';
    onPricingMethodChange();
    updateOrderLimitsHint();
    openModal('listingModal');
  }

  function openEditListingModal(item) {
    document.getElementById('lmTitle').textContent = 'Edit Listing — ' + item.product_name;
    document.getElementById('lmId').value = item.id;
    var priceSelect = document.getElementById('lmBrgyPrice');
    priceSelect.querySelectorAll('option[data-archived-price]').forEach(function (option) {
      option.remove();
    });
    var priceId = String(item.barangay_price_id || '');
    EXISTING_LISTING_PRICE_RULE = priceId ? {
      id: item.barangay_price_id,
      category_id: item.category_id,
      pricing_method: item.pricing_method,
      product_type: item.product_type,
      product_name: item.product_name,
      unit_price: item.unit_price,
      unit_label: item.unit_label
    } : null;
    if (priceId && !BRGY_PRICES.some(function (price) { return String(price.id) === priceId; })) {
      var archivedOption = document.createElement('option');
      archivedOption.value = priceId;
      archivedOption.textContent = item.product_name + ' — Existing barangay rate';
      archivedOption.setAttribute('data-archived-price', 'true');
      priceSelect.appendChild(archivedOption);
    }
    priceSelect.value = priceId;
    applyBarangayPrice(priceId);
    document.getElementById('lmWeight').value = item.livestock_weight_kg || '';
    document.getElementById('lmTotal').value = item.total_qty;
    document.getElementById('lmMin').value = item.min_order_qty;
    document.getElementById('lmMax').value = item.max_order_qty;
    document.getElementById('lmStart').value = item.selling_start_date;
    document.getElementById('lmEnd').value = item.selling_end_date;
    document.getElementById('lmPickup').value = item.pickup_address;
    document.getElementById('lmPhotos').value = '';
    document.getElementById('lmPhotos').required = false;
    EXISTING_PRODUCT_PHOTOS = item.photo_urls || [];
    renderPhotoPreviews(EXISTING_PRODUCT_PHOTOS);
    document.getElementById('lmDetails').value = item.details || '';
    onPricingMethodChange();
    updateOrderLimitsHint();
    openModal('listingModal');
  }

  function renderPhotoPreviews(urls) {
    var container = document.getElementById('lmPhotoPreview');
    container.innerHTML = '';
    urls.slice(0, 3).forEach(function (url) {
      var image = document.createElement('img');
      image.src = url;
      image.alt = 'Product photo preview';
      image.style.cssText = 'width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border)';
      container.appendChild(image);
    });
  }

  function previewProductPhotos(input) {
    var files = Array.from(input.files || []);
    input.setCustomValidity(files.length > 3 ? 'Choose no more than 3 product photos.' : '');
    if (files.length > 3) {
      input.reportValidity();
      return;
    }
    var urls = [];
    var pending = files.length;
    if (!pending) {
      renderPhotoPreviews(EXISTING_PRODUCT_PHOTOS);
      return;
    }
    files.forEach(function (file, index) {
      var reader = new FileReader();
      reader.onload = function () {
        urls[index] = reader.result;
        pending -= 1;
        if (!pending) renderPhotoPreviews(urls);
      };
      reader.readAsDataURL(file);
    });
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
