<?php
$counts = $supplyAnalytics['counts'] ?? ['all' => 0, 'oversupply' => 0, 'low_supply' => 0, 'balanced' => 0];
?>
<div class="page-wrap">
  <div class="portal-hero hero-admin">
    <div class="hero-badge">LGU Municipal Agriculture Office &bull; Surveillance</div>
    <h1>Municipal Harvest &amp; Supply Monitoring</h1>
    <p>Automatically see which commodities are in Over-Supply, Low Supply, or Balanced status across barangays alongside Supplier Pickup turnover.</p>
    <div class="quick-actions">
      <a href="<?= site_url('admin/accounts') ?>" class="btn" style="background:#f0c060;color:#222;font-weight:800">Manage Accounts (<?= (int) $pendingCount ?> Pending)</a>
      <a href="<?= site_url('admin/graphs') ?>" class="btn">Detailed Supply Graphs</a>
      <a href="<?= site_url('admin/orders') ?>" class="btn">Municipal Distribution Monitor</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Over-Supply</div><div class="stat-value" style="color:var(--red)"><?= (int) $counts['oversupply'] ?></div><div class="stat-sub">high unsold stock</div></div>
    <div class="stat-card"><div class="stat-label">Low Supply</div><div class="stat-value" style="color:#b45309"><?= (int) $counts['low_supply'] ?></div><div class="stat-sub">low / critical stock</div></div>
    <div class="stat-card"><div class="stat-label">Pending Approval</div><div class="stat-value" style="color:var(--gold)"><?= (int) $pendingCount ?></div><div class="stat-sub">accounts awaiting LGU check</div></div>
    <div class="stat-card"><div class="stat-label">Pickup Turnover</div><div class="stat-value" style="font-size:21px;color:var(--green)"><?= format_php((float) $turnover) ?></div><div class="stat-sub"><?= (int) $accountCount ?> accounts &bull; <?= (int) $listingCount ?> active listings</div></div>
  </div>

  <?= view('partials/weather_widget', ['roleCode' => 'lgu_admin', 'locationText' => $user['full_address'] ?? 'Isulan, Sultan Kudarat']) ?>

  <?= view('partials/admin_supply_surveillance', [
      'supplyAnalytics' => $supplyAnalytics,
      'supplyFilter'    => $supplyFilter ?? 'all',
      'baseFilterUrl'   => site_url('admin'),
      'showCharts'      => true,
  ]) ?>
</div>
