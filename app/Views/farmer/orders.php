<div class="page-wrap">
  <div class="portal-hero hero-farmer">
    <div class="hero-badge">Farmer Pickup Review &amp; Fulfillment</div>
    <h1>Incoming Customer Pickup Orders</h1>
    <p>Review customer pickup dates and accept or reject orders. Listings are already harvested, so accepted orders are immediately ready for pickup. The customer confirms collection.</p>
    <div class="quick-actions">
      <a href="<?= site_url('farmer/orders?status=all') ?>" class="btn">All (<?= count($allOrders) ?>)</a>
      <a href="<?= site_url('farmer/orders?status=pending') ?>" class="btn" style="background:#f0c060;color:#332200;font-weight:800">Pending Accept/Reject</a>
      <a href="<?= site_url('farmer/orders?status=accepted') ?>" class="btn">Accepted</a>
      <a href="<?= site_url('farmer/orders?status=completed') ?>" class="btn">Completed</a>
      <a href="<?= site_url('farmer/orders?status=rejected') ?>" class="btn">Rejected</a>
      <button type="button" class="btn-pdf" onclick="exportFarmerOrdersPDF()">&#128196; Export PDF</button>
    </div>
  </div>

  <?php if (empty($orders)): ?>
    <div class="panel" style="padding:48px 20px;text-align:center;color:var(--muted)">
      <h3>No orders found under this filter</h3>
      <a href="<?= site_url('farmer/sell') ?>" class="btn btn-primary" style="margin-top:12px">Manage My Listings</a>
    </div>
  <?php else: ?>
    <div class="panel">
      <div class="panel-head">
        <h2>Customer Pickup Orders (<?= count($orders) ?>)</h2>
        <span class="badge badge-pickup">Customer Pickup Only</span>
      </div>
      <div class="panel-body" style="padding:0">
        <div class="table-wrap">
          <table class="data-table mobile-cards-table">
            <thead>
              <tr>
                <th>Order &amp; Pickup Date</th>
                <th>Product</th>
                <th>Customer &amp; Contact</th>
                <th>Qty &amp; Total</th>
                <th>Pickup Progress</th>
                <th>Farmer Decision / Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $today = date('Y-m-d');
              foreach ($orders as $o):
                $st = $o['order_status'];
                $isToday = ($o['preferred_pickup_date'] === $today);
                $pillClass = match ($st) {
                    'completed' => 'status-completed',
                    'accepted'  => 'status-active',
                    'pending'   => 'status-pending',
                    default     => 'status-rejected',
                };
              ?>
                <tr>
                  <td data-label="Order / Pickup Date">
                    <div>
                      <strong class="order-id">#<?= esc($o['order_code']) ?></strong>
                      <div style="margin-top:5px;color:<?= $isToday ? 'var(--red)' : 'var(--green)' ?>">
                        <small style="display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em">Pickup day</small>
                        <strong style="display:block;font-size:21px;line-height:1.2;font-weight:800">
                          <?= esc(date('l', strtotime($o['preferred_pickup_date']))) ?>
                        </strong>
                        <span style="display:block;font-size:14px;font-weight:700">
                          <?= esc(date('M j, Y', strtotime($o['preferred_pickup_date']))) ?>
                        </span>
                        <?= $isToday ? '<span class="badge" style="background:#fee2e2;color:#991b1b;margin-left:4px">TODAY</span>' : '' ?>
                      </div>
                      <small style="color:var(--muted);font-size:11px"><?= esc($o['pickup_notes'] ?? '') ?></small>
                    </div>
                  </td>
                  <td data-label="Product">
                    <div style="display:flex;align-items:center;gap:10px">
                      <img src="<?= esc($o['photo_url']) ?>" alt="<?= esc($o['product_name']) ?>" class="order-thumb" data-photo-gallery="<?= esc(json_encode($o['photo_urls'] ?? [$o['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                      <strong><?= esc($o['product_name']) ?></strong>
                    </div>
                  </td>
                  <td data-label="Customer">
                    <div>
                      <strong><?= esc($o['supplier_name']) ?></strong>
                      <small style="display:block;color:var(--muted);font-size:11px"><?= esc($o['supplier_business'] ?? 'Customer') ?></small>
                      <a href="tel:<?= esc($o['supplier_phone']) ?>" style="color:var(--green);font-size:12px;font-weight:700"><?= esc($o['supplier_phone']) ?></a>
                    </div>
                  </td>
                  <td data-label="Qty / Total">
                    <div>
                      <strong><?= (int) $o['quantity_ordered'] ?> <?= esc($o['unit_label']) ?></strong>
                      <strong style="display:block;color:var(--green);font-size:15px"><?= format_php((float) $o['total_amount']) ?></strong>
                    </div>
                  </td>
                  <td data-label="Progress" class="no-label-flex">
                    <span class="status-pill <?= $pillClass ?>"><?= esc(ucfirst($st)) ?></span>
                    <?php if (in_array($st, ['pending', 'accepted', 'completed'], true)): ?>
                      <div style="min-width:220px;margin-top:8px">
                        <?= view('partials/order_stepper', ['order' => $o]) ?>
                      </div>
                    <?php elseif (! empty($o['farmer_decision_note'])): ?>
                      <small style="display:block;color:var(--muted);font-size:11px;margin-top:4px"><?= esc($o['farmer_decision_note']) ?></small>
                    <?php endif; ?>
                  </td>
                  <td data-label="Actions">
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                      <?php if ($st === 'pending'): ?>
                        <div style="flex-basis:100%;padding:9px 10px;border-radius:8px;background:#fff3cd;color:#7a4b00;font-size:12px;font-weight:700">
                          Contact farmer <?= esc($o['farmer_name']) ?> before accepting this order:
                          <?php if (! empty($o['farmer_phone'])): ?>
                            <a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', (string) $o['farmer_phone'])) ?>" style="display:block;margin-top:3px;color:#7a4b00;text-decoration:underline">
                              <?= esc($o['farmer_phone']) ?>
                            </a>
                          <?php else: ?>
                            <span style="display:block;margin-top:3px">Farmer phone number unavailable</span>
                          <?php endif; ?>
                        </div>
                        <form method="post" action="<?= site_url('farmer/orders/accept/' . $o['id']) ?>" onsubmit="return confirm(<?= esc(json_encode('Contact farmer ' . $o['farmer_name'] . ' at ' . ($o['farmer_phone'] ?: 'the listed phone number') . ' before accepting this order. Continue?'), 'attr') ?>)">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-primary">&#10003; Accept Order</button>
                        </form>
                        <button type="button" class="btn btn-sm btn-danger" onclick='openRejectModal(<?= (int) $o["id"] ?>, <?= json_encode($o["order_code"]) ?>)'>&times; Reject</button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- REJECT ORDER MODAL -->
<div class="modal-backdrop hidden" id="rejectModal">
  <div class="modal-box" style="max-width:440px">
    <div class="modal-head">
      <h2>Reject Customer Order</h2>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" id="rejectForm" action="">
      <?= csrf_field() ?>
      <div class="modal-body">
        <p style="font-size:13px;color:var(--muted);margin-bottom:12px" id="rejectOrderLabel">Stock will automatically be restored to your listing.</p>
        <div class="form-group">
          <label for="rejectReason">Reason for Rejecting Order</label>
          <textarea name="decision_note" id="rejectReason" required placeholder="e.g. Harvest damaged by rain, or customer did not arrive on pickup date."></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-danger">Confirm Reject &amp; Restore Stock</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openRejectModal(orderId, code) {
    document.getElementById('rejectForm').action = '<?= site_url('farmer/orders/reject/') ?>' + orderId;
    document.getElementById('rejectOrderLabel').textContent = 'Rejecting Order #' + code + ' will restore the reserved quantity back to your active listing.';
    openModal('rejectModal');
  }

  function exportFarmerOrdersPDF() {
    var rows = <?= json_encode(array_map(fn ($o) => [
        $o['order_code'],
        $o['product_name'],
        $o['supplier_name'],
        $o['quantity_ordered'] . ' ' . $o['unit_label'],
        'PHP ' . number_format((float) $o['total_amount'], 2),
        $o['preferred_pickup_date'],
        ucfirst($o['order_status']),
    ], $orders)) ?>;
    if (!rows.length) { showToast('No orders to export.', 'error'); return; }
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFillColor(26, 77, 43);
    doc.rect(0, 0, 297, 20, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(13);
    doc.text('A.N.I.H.A.N. — Farmer Incoming Pickup Orders', 14, 13);
    doc.autoTable({ startY: 25, head: [['Order #', 'Product', 'Customer', 'Quantity', 'Total', 'Pickup Date', 'Status']], body: rows, headStyles: { fillColor: [26, 77, 43] } });
    doc.save('ANIHAN_Farmer_Orders.pdf');
  }
</script>
