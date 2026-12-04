<div class="page-wrap">
  <div class="portal-hero hero-farmer">
    <div class="hero-badge">Market Hub &bull; Regional Barangay Benchmarks</div>
    <h1>Regional Harvest Prices &amp; Active Listings</h1>
    <p>Compare active farmgate prices across Isulan, Sultan Kudarat barangays. Only active listings within their selling period are shown.</p>
  </div>

  <form method="get" action="<?= site_url('farmer/shop') ?>" class="filter-bar">
    <div class="filter-tabs">
      <a href="<?= site_url('farmer/shop?cat=all&q=' . urlencode($q)) ?>" class="filter-tab <?= $cat === 'all' ? 'active' : '' ?>">All</a>
      <a href="<?= site_url('farmer/shop?cat=crop&q=' . urlencode($q)) ?>" class="filter-tab <?= $cat === 'crop' ? 'active' : '' ?>">Crops</a>
      <a href="<?= site_url('farmer/shop?cat=livestock&q=' . urlencode($q)) ?>" class="filter-tab <?= $cat === 'livestock' ? 'active' : '' ?>">Livestock</a>
      <a href="<?= site_url('farmer/shop?cat=eggs&q=' . urlencode($q)) ?>" class="filter-tab <?= $cat === 'eggs' ? 'active' : '' ?>">Eggs</a>
    </div>
    <input type="hidden" name="cat" value="<?= esc($cat) ?>">
    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Search benchmark produce...">
      <button type="submit" class="btn btn-sm btn-primary">Filter</button>
    </div>
  </form>

  <div class="panel">
    <div class="panel-body" style="padding:0">
      <div class="table-wrap">
        <table class="data-table mobile-cards-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Type</th>
              <th>Barangay</th>
              <th>Price</th>
              <th>Availability</th>
              <th>Selling Period</th>
              <th>Farmer</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($listings)): ?>
              <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--muted)">No active listings match your filters.</td></tr>
            <?php else: ?>
              <?php foreach ($listings as $item): ?>
                <tr>
                  <td data-label="Product">
                    <div style="display:flex;align-items:center;gap:10px">
                      <img src="<?= esc($item['photo_url']) ?>" alt="<?= esc($item['product_name']) ?>" class="order-thumb" data-photo-gallery="<?= esc(json_encode($item['photo_urls'] ?? [$item['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                      <strong><?= esc($item['product_name']) ?></strong>
                    </div>
                  </td>
                  <td data-label="Type"><span class="cat-tag cat-<?= esc($item['product_type']) ?>"><?= esc(ucfirst($item['product_type'])) ?></span></td>
                  <td data-label="Barangay"><?= esc($item['barangay_name']) ?>, <?= esc($item['municipality_name']) ?></td>
                  <td data-label="Price"><strong style="color:var(--green)"><?= format_php((float) $item['display_unit_price']) ?> / <?= esc($item['unit_label']) ?></strong></td>
                  <td data-label="Availability"><?= (int) $item['available_qty'] ?> <?= esc($item['unit_label']) ?></td>
                  <td data-label="Selling Period">
                    <span class="badge badge-pickup">Supplier Pickup</span>
                    <small style="display:block;margin-top:5px"><?= esc($item['selling_start_date']) ?> &ndash; <?= esc($item['selling_end_date']) ?></small>
                  </td>
                  <td data-label="Farmer"><?= esc($item['farmer_name']) ?><?= (int) $item['farmer_id'] === (int) $user['id'] ? ' (You)' : '' ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
