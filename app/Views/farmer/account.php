<div class="page-wrap">
  <div class="portal-hero hero-farmer">
    <div class="hero-badge">Farm Profile &amp; Ratings</div>
    <h1><?= esc($profile['full_name']) ?></h1>
    <p><?= esc($profile['farm_name'] ?? 'Farmstead') ?> &bull; <?= esc($profile['full_address']) ?></p>
  </div>

  <?= view('partials/weather_widget', ['roleCode' => 'farmer', 'locationText' => $profile['full_address']]) ?>

  <div class="grid-2">
    <div class="panel">
      <div class="panel-head"><h2>Farmer &amp; Farmstead Profile</h2></div>
      <div class="panel-body">
        <div class="alert-banner alert-success">
          Farmer Rating: <?= render_stars_html((float) ($profile['farmer_rating_avg'] ?? 0)) ?>
          <span>(<?= (int) ($profile['farmer_rating_count'] ?? 0) ?> supplier reviews)</span>
        </div>

        <form method="post" action="<?= site_url('farmer/account/update') ?>">
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="fName">Full Name</label>
            <input type="text" id="fName" name="full_name" value="<?= esc($profile['full_name']) ?>" required>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="fFarm">Farmstead Name</label>
              <input type="text" id="fFarm" name="farm_name" value="<?= esc($profile['farm_name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="fRsbsa">RSBSA Number</label>
              <input type="text" id="fRsbsa" name="rsbsa_number" value="<?= esc($profile['rsbsa_number'] ?? '') ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="fEmail">Email</label>
              <input type="email" id="fEmail" name="email" value="<?= esc($profile['email']) ?>" required>
            </div>
            <div class="form-group">
              <label for="fPhone">Mobile Number</label>
              <input type="text" id="fPhone" name="mobile_number" value="<?= esc($profile['mobile_number']) ?>" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="fPurok">Purok / Landmark</label>
              <input type="text" id="fPurok" name="purok_street" value="<?= esc($profile['purok_street'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label for="fBrgy">Barangay (Isulan Only)</label>
              <select id="fBrgy" name="barangay_name" required>
                <?php foreach ($barangays as $b): ?>
                  <option value="<?= esc($b['barangay_name']) ?>" <?= $b['barangay_name'] === $profile['barangay_name'] ? 'selected' : '' ?>><?= esc($b['barangay_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="fMuni">Municipality</label>
              <input type="text" id="fMuni" name="municipality_name" value="Isulan" readonly style="background:var(--cream)" required>
            </div>
            <div class="form-group">
              <label for="fProv">Province</label>
              <input type="text" id="fProv" name="province_name" value="Sultan Kudarat" readonly style="background:var(--cream)" required>
            </div>
          </div>
          <div class="form-group">
            <label for="fAvatar">Avatar URL</label>
            <input type="url" id="fAvatar" name="avatar_url" value="<?= esc($profile['avatar_url'] ?? '') ?>">
          </div>
          <button type="submit" class="btn btn-primary btn-full">Save Farm Profile</button>
        </form>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Recent Supplier Reviews</h2></div>
      <div class="panel-body">
        <?php if (empty($reviews)): ?>
          <p style="color:var(--muted);font-size:13px">No supplier reviews yet.</p>
        <?php else: ?>
          <?php foreach ($reviews as $rev): ?>
            <div style="padding:12px 0;border-bottom:1px solid var(--border)">
              <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px">
                <strong><?= esc($rev['supplier_name']) ?> &bull; <?= esc($rev['product_name']) ?></strong>
                <span style="color:var(--muted)"><?= esc(date('M d, Y', strtotime($rev['created_at']))) ?></span>
              </div>
              <div style="font-size:12px;margin:4px 0">
                Product: <?= (int) $rev['product_rating'] ?>/5 &bull; Farmer: <?= (int) $rev['farmer_rating'] ?>/5
              </div>
              <?php if (! empty($rev['farmer_comment'])): ?>
                <p style="font-size:13px;color:var(--ink2)"><?= esc($rev['farmer_comment']) ?></p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
