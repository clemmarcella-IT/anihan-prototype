<?php
$user = $user ?? session('user');
$roleCode = $user['role_code'] ?? 'farmer';
$activeNav = $activeNav ?? 'dashboard';

$navItems = match ($roleCode) {
    'supplier' => [
        ['key' => 'dashboard', 'label' => 'Dashboard',      'url' => site_url('supplier'),         'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>'],
        ['key' => 'shop',      'label' => 'Market',         'url' => site_url('supplier/shop'),    'icon' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>'],
        ['key' => 'orders',    'label' => 'My Orders',      'url' => site_url('supplier/orders'),  'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
        ['key' => 'chat',      'label' => 'Messages',       'url' => site_url('supplier/chat'),    'icon' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
        ['key' => 'account',   'label' => 'Profile',        'url' => site_url('supplier/account'), 'icon' => '<circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>'],
    ],
    'farmer' => [
        ['key' => 'dashboard', 'label' => 'Dashboard',      'url' => site_url('farmer'),           'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>'],
        ['key' => 'sell',      'label' => 'My Listings',    'url' => site_url('farmer/sell'),      'icon' => '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
        ['key' => 'orders',    'label' => 'Pickup Orders',  'url' => site_url('farmer/orders'),    'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
        ['key' => 'chat',      'label' => 'Messages',       'url' => site_url('farmer/chat'),      'icon' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
        ['key' => 'account',   'label' => 'Farm Profile',   'url' => site_url('farmer/account'),   'icon' => '<circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>'],
    ],
    'ag_worker' => [
        ['key' => 'farmers',   'label' => 'My Farmers',     'url' => site_url('ag-worker'),         'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/>'],
        ['key' => 'pricing',   'label' => 'Barangay Pricing','url' => site_url('ag-worker/pricing'),'icon' => '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
        ['key' => 'orders',    'label' => 'Pickup Monitor', 'url' => site_url('ag-worker/orders'),  'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
        ['key' => 'account',   'label' => 'Profile',        'url' => site_url('ag-worker/account'), 'icon' => '<circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>'],
    ],
    'lgu_admin' => [
        ['key' => 'dashboard', 'label' => 'Surveillance',   'url' => site_url('admin'),             'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>'],
        ['key' => 'accounts',  'label' => 'Accounts',       'url' => site_url('admin/accounts'),    'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>'],
        ['key' => 'graphs',    'label' => 'Graphs',         'url' => site_url('admin/graphs'),      'icon' => '<path d="M18 20V10M12 20V4M6 20v-6"/>'],
        ['key' => 'orders',    'label' => 'Distribution',   'url' => site_url('admin/orders'),      'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
        ['key' => 'account',   'label' => 'Profile',        'url' => site_url('admin/account'),     'icon' => '<circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>'],
    ],
    default => [],
};

$portalSubtitle = match ($roleCode) {
    'supplier'  => 'Supplier Portal',
    'farmer'    => 'Farmer Portal',
    'ag_worker' => 'Barangay Agri-Worker',
    'lgu_admin' => 'LGU Municipal Office',
    default     => 'Platform',
};

$brandBg = match ($roleCode) {
    'supplier'  => '#20548a',
    'ag_worker' => '#734606',
    'lgu_admin' => '#1b4f2c',
    default     => 'var(--green)',
};

$homeUrl = site_url(role_home_path($roleCode));
$profileUrl = match ($roleCode) {
    'supplier', 'farmer' => site_url($roleCode . '/account'),
    'ag_worker'           => site_url('ag-worker/account'),
    'lgu_admin'           => site_url('admin/account'),
    default               => $homeUrl,
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <title><?= esc($pageTitle ?? 'A.N.I.H.A.N.') ?></title>
  <link rel="stylesheet" href="<?= base_url('css/styles.css?v=' . filemtime(FCPATH . 'css/styles.css')) ?>">
  <script src="<?= base_url('js/app.js?v=' . filemtime(FCPATH . 'js/app.js')) ?>" defer></script>
  <script id="root-url-shell" src="<?= base_url('js/root-url-shell.js?v=' . filemtime(FCPATH . 'js/root-url-shell.js')) ?>" defer></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
</head>
<body class="portal-body">
  <header class="topbar">
    <div class="topbar-inner">
      <a href="<?= esc($homeUrl) ?>" class="brand">
        <div class="brand-mark" style="background:<?= esc($brandBg) ?>">
          <svg viewBox="0 0 48 48" fill="none">
            <path d="M24 40V18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M24 27c-9 0-14-4-14-11 8 0 13 3 14 11Z" fill="#EAA023"/>
            <path d="M24 20c1-8 6-12 14-12 0 7-5 12-14 12Z" fill="currentColor"/>
          </svg>
        </div>
        <div class="brand-text">
          <strong>A.N.I.H.A.N.</strong>
          <small><?= esc($portalSubtitle) ?></small>
        </div>
      </a>

      <nav id="mainNav">
        <?php foreach ($navItems as $item): ?>
          <a href="<?= esc($item['url']) ?>" class="nav-link <?= $activeNav === $item['key'] ? 'active' : '' ?>">
            <?= esc($item['label']) ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="topbar-right">
        <?php if (! empty($user['switched_from_ag_worker'])): ?>
          <a href="<?= site_url('auth/return-ag-worker') ?>" class="btn btn-sm" style="background:#f59e0b;color:#1e293b;font-weight:800">&larr; Back to Agri-Worker</a>
        <?php endif; ?>
        <a href="<?= esc($profileUrl) ?>" id="userChip" title="Account Profile">
          <span class="chip-av">
            <?php if (! empty($user['avatar_url'])): ?>
              <img src="<?= esc($user['avatar_url']) ?>" alt="<?= esc($user['full_name'] ?? 'User') ?>" class="profile-photo-viewer">
            <?php else: ?>
              <?= esc($user['initials'] ?? 'AN') ?>
            <?php endif; ?>
          </span>
          <div class="chip-info">
            <strong><?= esc($user['full_name'] ?? '') ?></strong>
            <small><?= esc($user['role_name'] ?? '') ?> &bull; <?= esc($user['barangay_name'] ?? '') ?></small>
          </div>
        </a>
        <a href="<?= site_url('auth/logout') ?>" id="logoutBtn">Log out</a>
        <button type="button" class="mobile-menu-btn" onclick="openMobileDrawer()" aria-label="Open menu">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="22" height="22">
            <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
          </svg>
        </button>
      </div>
    </div>
  </header>

  <?php if (! empty($user['switched_from_ag_worker'])): ?>
    <div style="background:#14532d;color:#fff;padding:10px 20px;font-size:13px;font-weight:600;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;border-bottom:2px solid #facc15">
      <span><strong style="background:#facc15;color:#1e293b;padding:2px 8px;border-radius:4px;font-size:11px;margin-right:6px">AGRI-WORKER ASSISTED MODE</strong> Assisting <strong><?= esc($user['full_name']) ?></strong> (<?= esc($user['barangay_name'] ?? '') ?>)</span>
      <a href="<?= site_url('auth/return-ag-worker') ?>" style="background:#facc15;color:#1e293b;border-radius:6px;padding:6px 12px;font-weight:800;font-size:12px">&larr; Return to Agri-Worker Portal</a>
    </div>
  <?php endif; ?>

  <!-- MOBILE SLIDE-OUT DRAWER -->
  <div class="mobile-drawer-backdrop" id="mobileDrawerBackdrop" onclick="closeMobileDrawer()"></div>
  <aside class="mobile-drawer" id="mobileDrawer">
    <div class="mobile-drawer-head">
      <div>
        <strong style="color:var(--green);font-size:15px"><?= esc($user['full_name'] ?? 'A.N.I.H.A.N.') ?></strong>
        <small style="display:block;color:var(--muted);font-size:11px"><?= esc($user['role_name'] ?? '') ?> &bull; <?= esc($user['barangay_name'] ?? '') ?></small>
      </div>
      <button type="button" class="modal-close" onclick="closeMobileDrawer()">&times;</button>
    </div>
    <div class="mobile-drawer-links">
      <?php foreach ($navItems as $item): ?>
        <a href="<?= esc($item['url']) ?>" class="nav-link <?= $activeNav === $item['key'] ? 'active' : '' ?>">
          <?= esc($item['label']) ?>
        </a>
      <?php endforeach; ?>
      <?php if (! empty($user['switched_from_ag_worker'])): ?>
        <a href="<?= site_url('auth/return-ag-worker') ?>" class="nav-link" style="background:#fef3c7;color:#92400e;font-weight:700">&larr; Back to Agri-Worker</a>
      <?php endif; ?>
      <hr style="border:0;border-top:1px solid var(--border);margin:8px 0">
      <a href="<?= site_url('auth/logout') ?>" class="nav-link" style="color:var(--red);font-weight:700">Log out</a>
    </div>
  </aside>
