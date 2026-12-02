<?php
$user = $user ?? session('user');
$roleCode = $user['role_code'] ?? 'farmer';
$activeNav = $activeNav ?? 'dashboard';

$mobileTabs = match ($roleCode) {
    'supplier' => [
        ['key' => 'dashboard', 'label' => 'Home',    'url' => site_url('supplier'),         'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>'],
        ['key' => 'shop',      'label' => 'Market',  'url' => site_url('supplier/shop'),    'icon' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>'],
        ['key' => 'orders',    'label' => 'Orders',  'url' => site_url('supplier/orders'),  'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
        ['key' => 'chat',      'label' => 'Chat',    'url' => site_url('supplier/chat'),    'icon' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
        ['key' => 'account',   'label' => 'Profile', 'url' => site_url('supplier/account'), 'icon' => '<circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>'],
    ],
    'farmer' => [
        ['key' => 'dashboard', 'label' => 'Home',     'url' => site_url('farmer'),         'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>'],
        ['key' => 'sell',      'label' => 'Listings', 'url' => site_url('farmer/sell'),    'icon' => '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
        ['key' => 'orders',    'label' => 'Pickups',  'url' => site_url('farmer/orders'),  'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
        ['key' => 'chat',      'label' => 'Chat',     'url' => site_url('farmer/chat'),    'icon' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
        ['key' => 'account',   'label' => 'Profile',  'url' => site_url('farmer/account'), 'icon' => '<circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>'],
    ],
    'ag_worker' => [
        ['key' => 'farmers',   'label' => 'Farmers', 'url' => site_url('ag-worker'),         'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>'],
        ['key' => 'pricing',   'label' => 'Pricing', 'url' => site_url('ag-worker/pricing'), 'icon' => '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
        ['key' => 'orders',    'label' => 'Pickups', 'url' => site_url('ag-worker/orders'),  'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
    ],
    'lgu_admin' => [
        ['key' => 'dashboard', 'label' => 'Overview', 'url' => site_url('admin'),          'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>'],
        ['key' => 'accounts',  'label' => 'Accounts', 'url' => site_url('admin/accounts'), 'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>'],
        ['key' => 'graphs',    'label' => 'Graphs',   'url' => site_url('admin/graphs'),   'icon' => '<path d="M18 20V10M12 20V4M6 20v-6"/>'],
        ['key' => 'orders',    'label' => 'Pickups',  'url' => site_url('admin/orders'),   'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
    ],
    default => [],
};
?>

  <!-- MOBILE STICKY BOTTOM NAV -->
  <nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
    <div class="mobile-bottom-nav-inner">
      <?php foreach ($mobileTabs as $tab): ?>
        <a href="<?= esc($tab['url']) ?>" class="mbn-item <?= $activeNav === $tab['key'] ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $tab['icon'] ?></svg>
          <span><?= esc($tab['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </nav>

  <div id="toastEl" class="toast-notif"></div>

  <?php if (session()->getFlashdata('success')): ?>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        showToast(<?= json_encode((string) session()->getFlashdata('success')) ?>, 'success');
      });
    </script>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        showToast(<?= json_encode((string) session()->getFlashdata('error')) ?>, 'error');
      });
    </script>
  <?php endif; ?>
</body>
</html>
