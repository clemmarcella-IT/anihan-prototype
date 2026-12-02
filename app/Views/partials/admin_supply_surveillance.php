<?php
$counts = $supplyAnalytics['counts'] ?? ['all' => 0, 'oversupply' => 0, 'low_supply' => 0, 'balanced' => 0];
$items = $supplyAnalytics['items'] ?? [];
$chartData = $supplyAnalytics['chartData'] ?? ['labels' => [], 'farmers' => [], 'suppliers' => [], 'available' => [], 'ordered' => [], 'statusSplit' => [0, 0, 0]];
$baseFilterUrl = $baseFilterUrl ?? site_url('admin');
$supplyFilter = $supplyFilter ?? 'all';
$showCharts = $showCharts ?? true;
?>

<?php if ($showCharts): ?>
  <div class="graph-grid-3">
    <div class="graph-card">
      <h3>Graph 1: Farmers Harvesting vs. Suppliers Buying</h3>
      <p>Compares overlapping farmers' estimated harvest windows against distinct suppliers ordering each product.</p>
      <canvas id="adminChartFarmersOverlap"></canvas>
    </div>
    <div class="graph-card">
      <h3>Graph 2: Supply Status Breakdown</h3>
      <p>Products classified as Over-Supply, Low Supply, or Balanced from harvest dates and supplier demand.</p>
      <canvas id="adminChartStatusSplit"></canvas>
    </div>
    <div class="graph-card">
      <h3>Graph 3: Available Supply vs. Ordered Volume</h3>
      <p>Combined unsold harvest across farmers vs. supplier order volume in current estimated date windows.</p>
      <canvas id="adminChartSupplyDemand"></canvas>
    </div>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Commodity Supply Status (Farmer Estimated Dates &amp; Supplier Buyers)</h2>
      <small style="color:var(--muted);font-size:12px">Determined by overlapping farmer estimated harvest dates and how many suppliers order each product (more buyers = Low/Balanced; fewer buyers = Over-Supply).</small>
    </div>
    <div class="filter-tabs">
      <a href="<?= esc($baseFilterUrl . '?supply=all') ?>" class="filter-tab <?= $supplyFilter === 'all' ? 'active' : '' ?>">All (<?= (int) $counts['all'] ?>)</a>
      <a href="<?= esc($baseFilterUrl . '?supply=oversupply') ?>" class="filter-tab <?= $supplyFilter === 'oversupply' ? 'active' : '' ?>">Over-Supply (<?= (int) $counts['oversupply'] ?>)</a>
      <a href="<?= esc($baseFilterUrl . '?supply=low_supply') ?>" class="filter-tab <?= $supplyFilter === 'low_supply' ? 'active' : '' ?>">Low Supply (<?= (int) $counts['low_supply'] ?>)</a>
      <a href="<?= esc($baseFilterUrl . '?supply=balanced') ?>" class="filter-tab <?= $supplyFilter === 'balanced' ? 'active' : '' ?>">Balanced (<?= (int) $counts['balanced'] ?>)</a>
    </div>
  </div>
  <div class="panel-body" style="padding:0">
    <?php if (empty($items)): ?>
      <div style="padding:36px 20px;text-align:center;color:var(--muted)">No listings match this supply filter right now.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table mobile-cards-table">
          <thead>
            <tr>
              <th>Commodity &amp; Barangay</th>
              <th>Estimated Harvest Dates</th>
              <th>Farmers vs. Suppliers</th>
              <th>Available / Ordered</th>
              <th>Supply Status</th>
              <th>Determination Basis</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $item):
              $st = $item['supply_status'];
              $stLabel = match ($st) {
                  'oversupply' => 'Over-Supply',
                  'low_supply' => 'Low Supply',
                  default      => 'Balanced',
              };
            ?>
              <tr>
                <td data-label="Commodity">
                  <strong><?= esc($item['product_name']) ?></strong>
                  <span class="cat-tag cat-<?= esc($item['product_type']) ?>" style="margin-left:4px"><?= esc(ucfirst($item['product_type'])) ?></span>
                  <small style="display:block;color:var(--muted);font-size:11px"><?= esc($item['barangay_name']) ?>, <?= esc($item['municipality_name']) ?> &bull; <?= esc($item['farmer_name']) ?></small>
                </td>
                <td data-label="Estimated Dates">
                  <strong><?= esc($item['selling_start_date']) ?></strong>
                  <small style="display:block;color:var(--muted);font-size:11px">to <?= esc($item['selling_end_date']) ?> (<?= (int) $item['days_left'] ?>d left)</small>
                </td>
                <td data-label="Farmers / Suppliers">
                  <strong><?= (int) $item['concurrent_farmers'] ?> farmer<?= (int) $item['concurrent_farmers'] !== 1 ? 's' : '' ?> harvesting</strong>
                  <small style="display:block;color:var(--muted);font-size:11px"><?= (int) $item['concurrent_suppliers'] ?> supplier<?= (int) $item['concurrent_suppliers'] !== 1 ? 's' : '' ?> buying</small>
                </td>
                <td data-label="Stock / Demand">
                  <strong><?= (int) $item['available_qty'] ?> / <?= (int) $item['total_qty'] ?> <?= esc($item['unit_label']) ?></strong>
                  <small style="display:block;color:var(--muted);font-size:11px">Ordered: <?= (int) $item['ordered_qty'] ?> <?= esc($item['unit_label']) ?></small>
                </td>
                <td data-label="Supply Status">
                  <span class="status-pill status-<?= esc($st) ?>"><?= esc($stLabel) ?></span>
                </td>
                <td data-label="Basis">
                  <span style="font-size:12px;color:var(--ink2)"><?= esc($item['supply_reason']) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($showCharts): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var cd = <?= json_encode($chartData) ?>;
    var el1 = document.getElementById('adminChartFarmersOverlap');
    if (el1) {
      new Chart(el1, {
        type: 'bar',
        data: {
          labels: cd.labels,
          datasets: [
            { label: 'Farmers Harvesting', data: cd.farmers, backgroundColor: '#c0392b' },
            { label: 'Suppliers Buying', data: cd.suppliers || [], backgroundColor: '#2563a8' }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
          plugins: { legend: { position: 'bottom' } }
        }
      });
    }
    var el2 = document.getElementById('adminChartStatusSplit');
    if (el2) {
      new Chart(el2, {
        type: 'doughnut',
        data: {
          labels: ['Over-Supply', 'Low Supply', 'Balanced'],
          datasets: [{ data: cd.statusSplit, backgroundColor: ['#c0392b', '#e07a14', '#2e6f40'] }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
      });
    }
    var el3 = document.getElementById('adminChartSupplyDemand');
    if (el3) {
      new Chart(el3, {
        type: 'bar',
        data: {
          labels: cd.labels,
          datasets: [
            { label: 'Available Supply', data: cd.available, backgroundColor: '#2e6f40' },
            { label: 'Ordered Demand', data: cd.ordered, backgroundColor: '#d97706' }
          ]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
      });
    }
  });
</script>
<?php endif; ?>
