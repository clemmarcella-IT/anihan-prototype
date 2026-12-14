<div class="page-wrap">
  <div class="portal-hero hero-supplier">
    <div class="hero-badge">Customer Profile &amp; Weather</div>
    <h1><?= esc($profile['full_name']) ?></h1>
    <p>Manage your customer business details, contact number, and barangay location for farm-gate pickups.</p>
  </div>

  <?= view('partials/weather_widget', ['roleCode' => 'supplier', 'locationText' => $profile['full_address']]) ?>

  <div class="grid-2">
    <div class="panel">
      <div class="panel-head"><h2>Customer Profile Details</h2></div>
      <div class="panel-body">
        <form method="post" action="<?= site_url('supplier/account/update') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="avatar-section">
            <div class="avatar-current-wrap">
              <img id="avatarPreview" class="profile-photo-viewer" src="<?= esc($profile['avatar_url'] ?: 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=200&q=80') ?>" alt="Avatar">
            </div>
            <div style="flex:1;min-width:190px">
              <label for="customerProfilePhoto" style="font-size:12px;font-weight:700;display:block;margin-bottom:6px">Upload Profile Photo</label>
              <input type="file" name="profile_photo" id="customerProfilePhoto" accept="image/jpeg,image/png,image/webp" data-avatar-preview="avatarPreview">
              <small style="display:block;color:var(--muted);margin-top:5px">JPG, PNG, or WebP; maximum 2 MB.</small>
            </div>
          </div>

          <div class="form-group">
            <label for="sName">Full Name</label>
            <input type="text" id="sName" name="full_name" value="<?= esc($profile['full_name']) ?>" required>
          </div>
          <div class="form-group">
            <label for="sBiz">Business / Market Stall Name</label>
            <input type="text" id="sBiz" name="business_name" value="<?= esc($profile['business_name'] ?? '') ?>">
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="sEmail">Email</label>
              <input type="email" id="sEmail" name="email" value="<?= esc($profile['email']) ?>" required>
            </div>
            <div class="form-group">
              <label for="sPhone">Mobile Number</label>
              <input type="tel" id="sPhone" name="mobile_number" value="<?= esc($profile['mobile_number']) ?>" inputmode="tel" pattern="[0-9+() -]*" data-numeric-input="phone" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="sPurok">Stall / Purok / Street</label>
              <input type="text" id="sPurok" name="purok_street" value="<?= esc($profile['purok_street'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label for="sBrgy">Barangay (Isulan Only)</label>
              <select id="sBrgy" name="barangay_name" required>
                <?php foreach ($barangays as $b): ?>
                  <option value="<?= esc($b['barangay_name']) ?>" <?= $b['barangay_name'] === $profile['barangay_name'] ? 'selected' : '' ?>><?= esc($b['barangay_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="sMuni">Municipality</label>
              <input type="text" id="sMuni" name="municipality_name" value="Isulan" readonly style="background:var(--cream)" required>
            </div>
            <div class="form-group">
              <label for="sProv">Province</label>
              <input type="text" id="sProv" name="province_name" value="Sultan Kudarat" readonly style="background:var(--cream)" required>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-full">Save Profile Changes</button>
        </form>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Role &amp; Pickup Information</h2></div>
      <div class="panel-body" style="font-size:13px;color:var(--ink2);line-height:1.7">
        <p><strong>Account Code:</strong> <?= esc($profile['user_code']) ?></p>
        <p><strong>Role:</strong> Customer</p>
        <p><strong>Fulfillment Mode:</strong> Customer Pickup Only (Direct Farm-Gate Collection)</p>
        <p style="margin-top:10px;color:var(--muted)">Customers browse active listings within their selling period, place orders within each product's min/max limits, select a preferred pickup date, and collect directly from the farmer.</p>
      </div>
    </div>
  </div>
</div>
