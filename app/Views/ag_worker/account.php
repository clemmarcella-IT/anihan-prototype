<div class="page-wrap">
  <div class="portal-hero hero-agworker">
    <div class="hero-badge">Agri-Worker Profile</div>
    <h1><?= esc($profile['full_name']) ?></h1>
    <p>Update your contact details and profile photo. Your assigned barangay is managed by the LGU administrator.</p>
  </div>

  <div class="grid-2">
    <div class="panel">
      <div class="panel-head"><h2>Profile Information</h2></div>
      <div class="panel-body">
        <form method="post" action="<?= site_url('ag-worker/account/update') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="avatar-section">
            <div class="avatar-current-wrap">
              <img id="workerAvatarPreview" class="profile-photo-viewer" src="<?= esc($profile['avatar_url'] ?: 'https://images.unsplash.com/photo-1607748862156-7c548e7e98f4?w=200&q=80') ?>" alt="Profile photo">
            </div>
            <div style="flex:1;min-width:190px">
              <label for="workerProfilePhoto" style="font-size:12px;font-weight:700;display:block;margin-bottom:6px">Upload Profile Photo</label>
              <input type="file" name="profile_photo" id="workerProfilePhoto" accept="image/jpeg,image/png,image/webp" data-avatar-preview="workerAvatarPreview">
              <small style="display:block;color:var(--muted);margin-top:5px">JPG, PNG, or WebP; maximum 2 MB.</small>
            </div>
          </div>

          <div class="form-group">
            <label for="workerName">Full Name</label>
            <input type="text" id="workerName" name="full_name" value="<?= esc($profile['full_name']) ?>" maxlength="150" required>
          </div>
          <div class="form-group">
            <label for="workerEmail">Email</label>
            <input type="email" id="workerEmail" name="email" value="<?= esc($profile['email']) ?>" maxlength="150" required>
          </div>
          <div class="form-group">
            <label for="workerPhone">Mobile Number</label>
            <input type="tel" id="workerPhone" name="mobile_number" value="<?= esc($profile['mobile_number']) ?>" maxlength="30" inputmode="tel" pattern="[0-9+() -]*" data-numeric-input="phone" required>
          </div>
          <div class="form-group">
            <label for="workerAddress">Purok / Office Address</label>
            <input type="text" id="workerAddress" name="purok_street" value="<?= esc($profile['purok_street'] ?? '') ?>" maxlength="180">
          </div>
          <div class="form-group">
            <label for="workerBarangay">Assigned Barangay</label>
            <input type="text" id="workerBarangay" value="<?= esc($profile['barangay_name']) ?>" readonly style="background:var(--cream)">
          </div>
          <button type="submit" class="btn btn-primary btn-full">Save Profile Changes</button>
        </form>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Account Details</h2></div>
      <div class="panel-body" style="font-size:13px;color:var(--ink2);line-height:1.7">
        <p><strong>Account Code:</strong> <?= esc($profile['user_code']) ?></p>
        <p><strong>Role:</strong> Agri-Worker</p>
        <p><strong>Assigned Barangay:</strong> <?= esc($profile['barangay_name']) ?></p>
        <p><strong>Office:</strong> <?= esc($profile['office_name'] ?? 'Municipal Agriculture Office') ?></p>
      </div>
    </div>
  </div>
</div>
