<?php
$counts = $supplyAnalytics['counts'] ?? ['all' => 0, 'oversupply' => 0, 'low_supply' => 0, 'balanced' => 0];
?>
<div class="page-wrap">
  <div class="portal-hero hero-admin">
    <div class="hero-badge">LGU Municipal Agriculture Office &bull; Surveillance</div>
    <h1>Municipal Harvest &amp; Supply Monitoring</h1>
    <p>Automatically see which commodities are in Over-Supply, Low Supply, or Balanced status across barangays alongside customer pickup turnover.</p>
    <div class="quick-actions">
      <a href="<?= site_url('admin/accounts') ?>" class="btn" style="background:#f0c060;color:#222;font-weight:800">Manage Accounts</a>
      <a href="<?= site_url('admin/graphs') ?>" class="btn">Detailed Supply Graphs</a>
      <a href="<?= site_url('admin/orders') ?>" class="btn">Municipal Distribution Monitor</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Over-Supply</div><div class="stat-value" style="color:var(--red)"><?= (int) $counts['oversupply'] ?></div><div class="stat-sub">high unsold stock</div></div>
    <div class="stat-card"><div class="stat-label">Low Supply</div><div class="stat-value" style="color:#b45309"><?= (int) $counts['low_supply'] ?></div><div class="stat-sub">low / critical stock</div></div>
    <div class="stat-card"><div class="stat-label">Pickup Turnover</div><div class="stat-value" style="font-size:21px;color:var(--green)"><?= format_php((float) $turnover) ?></div><div class="stat-sub"><?= (int) $accountCount ?> accounts &bull; <?= (int) $listingCount ?> active listings</div></div>
  </div>

  <?= view('partials/weather_widget', ['roleCode' => 'lgu_admin', 'locationText' => $user['full_address'] ?? 'Isulan, Sultan Kudarat']) ?>

  <div class="panel" style="margin-bottom:24px">
    <div class="panel-head">
      <h2>Agri-Workers by Barangay</h2>
      <a href="<?= site_url('admin/accounts/ag-workers') ?>" class="btn btn-sm btn-secondary">Manage Agri-Workers</a>
    </div>
    <div class="panel-body" style="padding:0">
      <div class="table-wrap">
        <table class="data-table mobile-cards-table">
          <thead>
            <tr><th>Barangay</th><th>Active Agri-Workers</th><th>Coverage</th></tr>
          </thead>
          <tbody>
            <?php foreach ($agWorkerCoverage as $barangay): ?>
              <tr>
                <td data-label="Barangay"><strong><?= esc($barangay['barangay_name']) ?></strong></td>
                <td data-label="Active Agri-Workers"><?= (int) $barangay['worker_count'] ?></td>
                <td data-label="Coverage">
                  <span class="status-pill <?= $barangay['worker_count'] > 0 ? 'status-active' : 'status-pending' ?>">
                    <?= $barangay['worker_count'] > 0 ? 'Assigned' : 'Needs assignment' ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?= view('partials/admin_supply_surveillance', [
      'supplyAnalytics' => $supplyAnalytics,
      'supplyFilter'    => $supplyFilter ?? 'all',
      'baseFilterUrl'   => site_url('admin'),
      'showCharts'      => true,
  ]) ?>
</div>
