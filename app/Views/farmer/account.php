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

        <form method="post" action="<?= site_url('farmer/account/update') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="avatar-section">
            <div class="avatar-current-wrap">
              <img id="farmerAvatarPreview" class="profile-photo-viewer" src="<?= esc($profile['avatar_url'] ?: 'https://images.unsplash.com/photo-1595211877493-41a4e5f236b3?w=200&q=80') ?>" alt="Profile photo">
            </div>
            <div style="flex:1;min-width:190px">
              <label for="farmerProfilePhoto" style="font-size:12px;font-weight:700;display:block;margin-bottom:6px">Upload Profile Photo</label>
              <input type="file" name="profile_photo" id="farmerProfilePhoto" accept="image/jpeg,image/png,image/webp" data-avatar-preview="farmerAvatarPreview">
              <small style="display:block;color:var(--muted);margin-top:5px">JPG, PNG, or WebP; maximum 2 MB.</small>
            </div>
          </div>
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
              <?php if (! empty($user['switched_from_ag_worker'])): ?>
                <input type="text" id="fBrgy" value="<?= esc($profile['barangay_name']) ?>" readonly style="background:var(--cream)">
              <?php else: ?>
                <select id="fBrgy" name="barangay_name" required>
                  <?php foreach ($barangays as $b): ?>
                    <option value="<?= esc($b['barangay_name']) ?>" <?= $b['barangay_name'] === $profile['barangay_name'] ? 'selected' : '' ?>><?= esc($b['barangay_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>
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
          <div class="table-wrap">
            <table class="data-table mobile-cards-table">
              <thead>
                <tr><th>Supplier &amp; Product</th><th>Date</th><th>Ratings</th><th>Comment</th></tr>
              </thead>
              <tbody>
                <?php foreach ($reviews as $rev): ?>
                  <tr>
                    <td data-label="Supplier & Product">
                      <strong><?= esc($rev['supplier_name']) ?></strong>
                      <small style="display:block;color:var(--muted)"><?= esc($rev['product_name']) ?></small>
                    </td>
                    <td data-label="Date"><?= esc(date('M d, Y', strtotime($rev['created_at']))) ?></td>
                    <td data-label="Ratings">
                      Product: <?= (int) $rev['product_rating'] ?>/5<br>
                      Farmer: <?= (int) $rev['farmer_rating'] ?>/5
                    </td>
                    <td data-label="Comment"><?= esc($rev['farmer_comment'] ?: 'No comment') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
