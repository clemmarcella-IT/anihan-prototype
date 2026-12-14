<div class="page-wrap">
  <div class="portal-hero hero-admin">
    <div class="hero-badge">LGU Administrator Profile</div>
    <h1><?= esc($profile['full_name']) ?></h1>
    <p>Update your contact details and profile photo.</p>
  </div>

  <div class="grid-2">
    <div class="panel">
      <div class="panel-head"><h2>Profile Information</h2></div>
      <div class="panel-body">
        <form method="post" action="<?= site_url('admin/account/update') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="avatar-section">
            <div class="avatar-current-wrap">
              <img id="adminAvatarPreview" class="profile-photo-viewer" src="<?= esc($profile['avatar_url'] ?: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&q=80') ?>" alt="Profile photo">
            </div>
            <div style="flex:1;min-width:190px">
              <label for="adminProfilePhoto" style="font-size:12px;font-weight:700;display:block;margin-bottom:6px">Upload Profile Photo</label>
              <input type="file" name="profile_photo" id="adminProfilePhoto" accept="image/jpeg,image/png,image/webp" data-avatar-preview="adminAvatarPreview">
              <small style="display:block;color:var(--muted);margin-top:5px">JPG, PNG, or WebP; maximum 2 MB.</small>
            </div>
          </div>

          <div class="form-group">
            <label for="adminName">Full Name</label>
            <input type="text" id="adminName" name="full_name" value="<?= esc($profile['full_name']) ?>" maxlength="150" required>
          </div>
          <div class="form-group">
            <label for="adminEmail">Email</label>
            <input type="email" id="adminEmail" name="email" value="<?= esc($profile['email']) ?>" maxlength="150" required>
          </div>
          <div class="form-group">
            <label for="adminPhone">Mobile Number</label>
            <input type="tel" id="adminPhone" name="mobile_number" value="<?= esc($profile['mobile_number']) ?>" maxlength="30" inputmode="tel" pattern="[0-9+() -]*" data-numeric-input="phone" required>
          </div>
          <div class="form-group">
            <label for="adminAddress">Office / Purok Address</label>
            <input type="text" id="adminAddress" name="purok_street" value="<?= esc($profile['purok_street'] ?? '') ?>" maxlength="180">
          </div>
          <button type="submit" class="btn btn-primary btn-full">Save Profile Changes</button>
        </form>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Account Details</h2></div>
      <div class="panel-body" style="font-size:13px;color:var(--ink2);line-height:1.7">
        <p><strong>Account Code:</strong> <?= esc($profile['user_code']) ?></p>
        <p><strong>Role:</strong> LGU Administrator</p>
        <p><strong>Municipality:</strong> <?= esc($profile['municipality_name'] ?? 'Isulan') ?></p>
        <p><strong>Province:</strong> <?= esc($profile['province_name'] ?? 'Sultan Kudarat') ?></p>
      </div>
    </div>
  </div>
</div>
