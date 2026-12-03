<div class="page-wrap">
  <div class="portal-hero hero-supplier">
    <div class="hero-badge">Market Catalog &bull; Supplier Pickup Only</div>
    <h1>Browse Active Harvests, Livestock &amp; Eggs</h1>
    <p>Prices are set per barangay by the Agri-Worker. Listings automatically close after their selling period ends. Select your preferred farm-gate pickup date when ordering.</p>
  </div>

  <!-- FILTERS BAR -->
  <form method="get" action="<?= site_url('supplier/shop') ?>" class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('supplier/shop?cat=all&barangay_id=' . $barangayId . '&q=' . urlencode($q) . '&sort=' . urlencode($sort)) ?>" class="filter-tab <?= $cat === 'all' ? 'active' : '' ?>">All Products</a>
      <a href="<?= site_url('supplier/shop?cat=crop&barangay_id=' . $barangayId . '&q=' . urlencode($q) . '&sort=' . urlencode($sort)) ?>" class="filter-tab <?= $cat === 'crop' ? 'active' : '' ?>">Agricultural Crops</a>
      <a href="<?= site_url('supplier/shop?cat=livestock&barangay_id=' . $barangayId . '&q=' . urlencode($q) . '&sort=' . urlencode($sort)) ?>" class="filter-tab <?= $cat === 'livestock' ? 'active' : '' ?>">Livestock</a>
      <a href="<?= site_url('supplier/shop?cat=eggs&barangay_id=' . $barangayId . '&q=' . urlencode($q) . '&sort=' . urlencode($sort)) ?>" class="filter-tab <?= $cat === 'eggs' ? 'active' : '' ?>">Eggs</a>
    </div>

    <select name="barangay_id" onchange="this.form.submit()" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:13px;background:#fff">
      <option value="0">All Barangays</option>
      <?php foreach ($barangays as $b): ?>
        <option value="<?= (int) $b['id'] ?>" <?= (int) $barangayId === (int) $b['id'] ? 'selected' : '' ?>>
          <?= esc($b['barangay_name']) ?> (<?= esc($b['municipality_name']) ?>)
        </option>
      <?php endforeach; ?>
    </select>

    <input type="hidden" name="cat" value="<?= esc($cat) ?>">

    <select name="sort" onchange="this.form.submit()" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:13px;background:#fff">
      <option value="default" <?= $sort === 'default' ? 'selected' : '' ?>>Sort: Latest</option>
      <option value="price-asc" <?= $sort === 'price-asc' ? 'selected' : '' ?>>Price: Low to High</option>
      <option value="price-desc" <?= $sort === 'price-desc' ? 'selected' : '' ?>>Price: High to Low</option>
      <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
    </select>

    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search product, farmer, barangay...">
      <button type="submit" class="btn btn-sm btn-primary">Search</button>
    </div>
  </form>

  <p style="font-size:13px;color:var(--muted);margin-bottom:14px">
    Showing <strong><?= count($listings) ?></strong> active listing(s) within selling period &bull; Fulfillment: <strong>Supplier Pickup Only</strong>
  </p>

  <?php if (empty($listings)): ?>
    <div class="panel" style="padding:48px 20px;text-align:center;color:var(--muted)">
      <h3>No active listings match your filters</h3>
      <p style="margin-top:6px">Listings whose selling period has ended are automatically closed and removed from active display.</p>
      <a href="<?= site_url('supplier/shop') ?>" class="btn btn-primary" style="margin-top:14px">Reset Filters</a>
    </div>
  <?php else: ?>
    <div class="panel">
      <div class="panel-body" style="padding:0">
        <div class="table-wrap">
          <table class="data-table mobile-cards-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Stock &amp; Limits</th>
                <th>Selling Period</th>
                <th>Farmer &amp; Location</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($listings as $item):
                $maxCap = min((int) $item['max_order_qty'], (int) $item['available_qty']);
                $canOrder = (int) $item['available_qty'] >= (int) $item['min_order_qty'];
              ?>
                <tr>
                  <td data-label="Product">
                    <div style="display:flex;align-items:center;gap:10px">
                      <img src="<?= esc($item['photo_url']) ?>" alt="<?= esc($item['product_name']) ?>" class="order-thumb">
                      <div>
                        <strong><?= esc($item['product_name']) ?></strong>
                        <small style="display:block;color:var(--muted);font-size:11px"><?= esc($item['english_name'] ?? $item['category_name']) ?> &bull; <?= esc(ucfirst($item['product_type'])) ?></small>
                        <span style="font-size:11px"><?= render_stars_html((float) $item['rating_avg']) ?> <span style="color:var(--muted)">(<?= (int) $item['rating_count'] ?>)</span></span>
                      </div>
                    </div>
                  </td>
                  <td data-label="Price">
                    <?php if ($item['pricing_method'] === 'per_kg_liveweight'): ?>
                      <strong style="color:var(--green)"><?= format_php((float) $item['display_unit_price']) ?> / head</strong>
                      <small style="display:block;color:var(--muted);font-size:11px"><?= number_format((float) $item['livestock_weight_kg'], 1) ?> kg &times; <?= format_php((float) $item['unit_price']) ?>/kg</small>
                    <?php else: ?>
                      <strong style="color:var(--green)"><?= format_php((float) $item['unit_price']) ?> / <?= esc($item['unit_label']) ?></strong>
                    <?php endif; ?>
                  </td>
                  <td data-label="Stock & Limits">
                    <strong><?= (int) $item['available_qty'] ?> / <?= (int) $item['total_qty'] ?> <?= esc($item['unit_label']) ?></strong>
                    <?php if ($item['pricing_method'] !== 'per_kg_liveweight'): ?>
                      <small style="display:block;color:var(--muted);font-size:11px">Min <?= (int) $item['min_order_qty'] ?> &bull; Max <?= (int) $item['max_order_qty'] ?> <?= esc($item['unit_label']) ?></small>
                    <?php else: ?>
                      <small style="display:block;color:var(--muted);font-size:11px">Order by head; up to available stock</small>
                    <?php endif; ?>
                    <div style="height:5px;background:var(--border);border-radius:3px;overflow:hidden;margin-top:5px">
                      <div style="width:<?= (int) $item['stock_pct'] ?>%;height:100%;background:var(--green)"></div>
                    </div>
                  </td>
                  <td data-label="Selling Period">
                    <span class="badge badge-pickup">Supplier Pickup</span>
                    <small style="display:block;margin-top:5px"><?= esc($item['selling_start_date']) ?> &ndash; <?= esc($item['selling_end_date']) ?></small>
                  </td>
                  <td data-label="Farmer & Location">
                    <strong><?= esc($item['farmer_name']) ?></strong>
                    <small style="display:block;color:var(--muted);font-size:11px"><?= esc($item['barangay_name']) ?>, <?= esc($item['municipality_name']) ?></small>
                    <a href="tel:<?= esc($item['farmer_phone']) ?>" style="font-size:11px;color:var(--green);font-weight:700"><?= esc($item['farmer_phone']) ?></a>
                  </td>
                  <td data-label="Action">
                    <?php if ($canOrder): ?>
                      <button type="button" class="btn btn-primary btn-sm"
                        onclick='openPickupOrderModal(<?= json_encode([
                    "id"                  => (int) $item["id"],
                    "product_name"        => $item["product_name"],
                    "english_name"        => $item["english_name"] ?? "",
                    "product_type"        => $item["product_type"],
                    "pricing_method"      => $item["pricing_method"],
                    "pricing_label"       => pricing_method_label($item["pricing_method"]),
                    "unit_label"          => $item["unit_label"],
                    "unit_price"          => (float) $item["unit_price"],
                    "livestock_weight_kg" => $item["livestock_weight_kg"] !== null ? (float) $item["livestock_weight_kg"] : null,
                    "display_unit_price"  => (float) $item["display_unit_price"],
                    "available_qty"       => (int) $item["available_qty"],
                    "min_order_qty"       => (int) $item["min_order_qty"],
                    "max_order_qty"       => $maxCap,
                    "selling_start_date"  => $item["selling_start_date"],
                    "selling_end_date"    => $item["selling_end_date"],
                    "pickup_address"      => $item["pickup_address"],
                    "farmer_name"         => $item["farmer_name"],
                    "farmer_phone"        => $item["farmer_phone"],
                    "barangay_name"       => $item["barangay_name"],
                    "photo_url"           => $item["photo_url"],
                    "photo_urls"          => $item["photo_urls"],
                    "details"             => $item["details"] ?? "",
                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                        Order
                      </button>
                    <?php else: ?>
                      <button type="button" class="btn btn-secondary btn-sm" disabled>Below Min</button>
                    <?php endif; ?>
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

<!-- SUPPLIER PICKUP ORDER MODAL -->
<div class="modal-backdrop hidden" id="orderModal">
  <div class="modal-box" style="max-width:540px">
    <div class="modal-head">
      <h2>Place Supplier Pickup Order</h2>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" action="<?= site_url('supplier/orders/place') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="listing_id" id="omListingId">

      <div class="modal-body">
        <img id="omPhoto" src="" alt="Product" style="width:100%;height:190px;object-fit:cover;border-radius:10px;margin-bottom:8px">
        <div id="omPhotoGallery" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px"></div>
        <h3 id="omName" style="font-size:18px;font-weight:800"></h3>
        <p id="omSub" style="font-size:12px;color:var(--muted);margin-bottom:10px"></p>

        <div style="background:var(--cream);border:1px solid var(--border);border-radius:10px;padding:12px 14px;margin-bottom:14px;font-size:13px">
          <div style="display:flex;justify-content:space-between;padding:4px 0"><span>Farmer:</span><strong id="omFarmer"></strong></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0"><span>Pickup Location:</span><strong id="omPickupAddr" style="text-align:right;max-width:65%"></strong></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0"><span>Fulfillment Mode:</span><span class="badge badge-pickup">Supplier Pickup Only</span></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0"><span>Selling Period:</span><strong id="omPeriod"></strong></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0"><span>Pricing Method:</span><strong id="omPricingMethod"></strong></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0"><span>Barangay Rate:</span><strong id="omRate" style="color:var(--green)"></strong></div>
          <div id="omLimitsRow" style="display:flex;justify-content:space-between;padding:4px 0"><span>Order Limits:</span><strong id="omLimits"></strong></div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="omQty">Order Quantity (<span id="omUnitLbl"></span>)</label>
            <input type="number" name="quantity_ordered" id="omQty" required oninput="recalcOrderTotal()">
            <div class="form-hint" id="omQtyHint"></div>
          </div>
          <div class="form-group">
            <label for="omPickupDate">Preferred Pickup Date *</label>
            <input type="date" name="preferred_pickup_date" id="omPickupDate" required min="<?= date('Y-m-d') ?>">
            <div class="form-hint">Date you will collect from the farm gate</div>
          </div>
        </div>

        <div class="form-group">
          <label for="omNotes">Pickup Vehicle / Collector Notes</label>
          <input type="text" name="pickup_notes" id="omNotes" placeholder="e.g. Van plate ABC-123, arriving 7:30 AM">
        </div>

        <div style="background:var(--green-soft);border:1px solid #b3d9be;border-radius:10px;padding:14px;text-align:center">
          <span style="font-size:12px;color:var(--muted);display:block" id="omFormulaDesc">Calculated Total</span>
          <strong id="omTotal" style="font-size:26px;font-weight:800;color:var(--green)">₱0</strong>
        </div>
      </div>

      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Confirm Supplier Pickup Order</button>
      </div>
    </form>
  </div>
</div>

<script>
  var _activeListing = null;

  function openPickupOrderModal(item) {
    _activeListing = item;
    document.getElementById('omListingId').value = item.id;
    document.getElementById('omPhoto').src = item.photo_url;
    var gallery = document.getElementById('omPhotoGallery');
    gallery.innerHTML = '';
    (item.photo_urls || [item.photo_url]).forEach(function (url, index) {
      var thumbnail = document.createElement('img');
      thumbnail.src = url;
      thumbnail.alt = 'Product photo ' + (index + 1);
      thumbnail.style.cssText = 'width:58px;height:58px;object-fit:cover;border-radius:6px;cursor:pointer;border:1px solid var(--border)';
      thumbnail.addEventListener('click', function () {
        document.getElementById('omPhoto').src = url;
      });
      gallery.appendChild(thumbnail);
    });
    document.getElementById('omName').textContent = item.product_name;
    document.getElementById('omSub').textContent = (item.english_name || '') + ' • ' + item.barangay_name;
    document.getElementById('omFarmer').textContent = item.farmer_name + ' (' + item.farmer_phone + ')';
    document.getElementById('omPickupAddr').textContent = item.pickup_address;
    document.getElementById('omPeriod').textContent = item.selling_start_date + ' to ' + item.selling_end_date;
    document.getElementById('omPricingMethod').textContent = item.pricing_label;
    document.getElementById('omUnitLbl').textContent = item.unit_label;

    if (item.pricing_method === 'per_kg_liveweight') {
      document.getElementById('omRate').textContent = '₱' + item.unit_price.toLocaleString('en-PH') + '/kg × ' + item.livestock_weight_kg + 'kg = ₱' + item.display_unit_price.toLocaleString('en-PH') + '/head';
    } else {
      document.getElementById('omRate').textContent = '₱' + item.unit_price.toLocaleString('en-PH') + ' / ' + item.unit_label;
    }

    document.getElementById('omLimitsRow').style.display = item.pricing_method === 'per_kg_liveweight' ? 'none' : 'flex';
    document.getElementById('omLimits').textContent = 'Min ' + item.min_order_qty + ' — Max ' + item.max_order_qty + ' ' + item.unit_label;

    var qtyInp = document.getElementById('omQty');
    qtyInp.min = item.min_order_qty;
    qtyInp.max = item.max_order_qty;
    qtyInp.value = item.min_order_qty;
    document.getElementById('omQtyHint').textContent = item.pricing_method === 'per_kg_liveweight'
      ? 'Enter the number of head(s) to order (available: ' + item.available_qty + ').'
      : 'Allowed: ' + item.min_order_qty + ' to ' + item.max_order_qty + ' (Stock: ' + item.available_qty + ')';

    var dateInp = document.getElementById('omPickupDate');
    var today = '<?= date('Y-m-d') ?>';
    dateInp.min = today;
    dateInp.value = item.selling_start_date > today ? item.selling_start_date : today;

    recalcOrderTotal();
    openModal('orderModal');
  }

  function recalcOrderTotal() {
    if (!_activeListing) return;
    var qtyInp = document.getElementById('omQty');
    var qty = parseInt(qtyInp.value, 10);
    if (isNaN(qty)) qty = _activeListing.min_order_qty;

    var total = 0;
    var desc = '';
    if (_activeListing.pricing_method === 'per_kg_liveweight') {
      var w = _activeListing.livestock_weight_kg || 0;
      total = qty * w * _activeListing.unit_price;
      desc = qty + ' head(s) × ' + w + ' kg × ₱' + _activeListing.unit_price.toLocaleString('en-PH') + '/kg';
    } else {
      total = qty * _activeListing.unit_price;
      desc = qty + ' ' + _activeListing.unit_label + ' × ₱' + _activeListing.unit_price.toLocaleString('en-PH') + '/' + _activeListing.unit_label;
    }

    document.getElementById('omFormulaDesc').textContent = desc;
    document.getElementById('omTotal').textContent = '₱' + total.toLocaleString('en-PH', { minimumFractionDigits: total % 1 ? 2 : 0, maximumFractionDigits: 2 });
  }
</script>
