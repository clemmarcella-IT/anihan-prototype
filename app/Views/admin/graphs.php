<div class="page-wrap">
  <div class="portal-hero hero-admin">
    <div class="hero-badge">Predictive Analytics &amp; Supply Status</div>
    <h1>Supply Surveillance Graphs &amp; Status Monitor</h1>
    <p>Monitor live municipal over-supply vs. low-supply commodities, remaining stock levels, and selling periods across barangays.</p>
  </div>

  <?= view('partials/admin_supply_surveillance', [
      'supplyAnalytics' => $supplyAnalytics,
      'supplyFilter'    => $supplyFilter ?? 'all',
      'baseFilterUrl'   => site_url('admin/graphs'),
      'showCharts'      => true,
  ]) ?>
</div>
