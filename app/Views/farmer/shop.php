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

  <div class="product-grid">
    <?php foreach ($listings as $item): ?>
      <div class="product-card">
        <img class="card-img" src="<?= esc($item['photo_url']) ?>" alt="<?= esc($item['product_name']) ?>" loading="lazy">
        <div class="card-body">
          <div class="card-top">
            <div class="item-name"><?= esc($item['product_name']) ?></div>
            <span class="cat-tag cat-<?= esc($item['product_type']) ?>"><?= esc(ucfirst($item['product_type'])) ?></span>
          </div>
          <div class="item-english"><?= esc($item['barangay_name']) ?>, <?= esc($item['municipality_name']) ?></div>
          <div class="card-price"><?= format_php((float) $item['display_unit_price']) ?> <span>/ <?= esc($item['unit_label']) ?></span></div>
          <div class="card-meta" style="margin-top:6px">
            <span class="badge badge-pickup">Supplier Pickup</span>
            <span class="badge badge-period"><?= esc($item['selling_start_date']) ?> &ndash; <?= esc($item['selling_end_date']) ?></span>
          </div>
          <div class="card-farmer">
            <div class="farmer-av"><?= esc($item['farmer_initials']) ?></div>
            <div>
              <div class="farmer-name"><?= esc($item['farmer_name']) ?><?= (int) $item['farmer_id'] === (int) $user['id'] ? ' (You)' : '' ?></div>
              <div class="farmer-loc"><?= (int) $item['available_qty'] ?> <?= esc($item['unit_label']) ?> available</div>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
