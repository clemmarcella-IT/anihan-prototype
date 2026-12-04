<div class="page-wrap">
  <div class="portal-hero hero-supplier">
    <div class="hero-badge">Supplier Pickup Tracker</div>
    <h1>My Pickup Orders</h1>
    <p>Listings are already harvested and ready for sale. Once the farmer accepts an order, it is ready for pickup; confirm collection here after pickup.</p>
    <div class="quick-actions">
      <a href="<?= site_url('supplier/orders?status=all') ?>" class="btn <?= $statusFilter === 'all' ? 'btn-warn' : '' ?>">All (<?= count($allOrders) ?>)</a>
      <a href="<?= site_url('supplier/orders?status=pending') ?>" class="btn">Pending Farmer</a>
      <a href="<?= site_url('supplier/orders?status=accepted') ?>" class="btn">Accepted / Ready</a>
      <a href="<?= site_url('supplier/orders?status=completed') ?>" class="btn">Completed</a>
      <a href="<?= site_url('supplier/orders?status=rejected') ?>" class="btn">Rejected</a>
      <button type="button" class="btn-pdf" onclick="exportSupplierOrdersPDF()">&#128196; Export PDF</button>
    </div>
  </div>

  <?php if (empty($orders)): ?>
    <div class="panel" style="padding:48px 20px;text-align:center;color:var(--muted)">
      <h3>No orders found under this filter</h3>
      <p style="margin-top:6px">Browse active harvests and schedule a Supplier Pickup order.</p>
      <a href="<?= site_url('supplier/shop') ?>" class="btn btn-primary" style="margin-top:14px">Browse Market</a>
    </div>
  <?php else: ?>
    <div class="panel">
      <div class="panel-head">
        <h2>Supplier Pickup Orders (<?= count($orders) ?>)</h2>
        <span class="badge badge-pickup">Fulfillment: Supplier Pickup Only</span>
      </div>
      <div class="panel-body" style="padding:0">
        <div class="table-wrap">
          <table class="data-table mobile-cards-table" id="supplierOrdersTable">
            <thead>
              <tr>
                <th>Order &amp; Pickup Date</th>
                <th>Product</th>
                <th>Farmer &amp; Farm Gate</th>
                <th>Quantity &amp; Total</th>
                <th>Status &amp; Progress</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o):
                $st = $o['order_status'];
                $pillClass = match ($st) {
                    'completed' => 'status-completed',
                    'accepted'  => 'status-active',
                    'pending'   => 'status-pending',
                    default     => 'status-rejected',
                };
              ?>
                <tr>
                  <td data-label="Order / Pickup">
                    <div>
                      <strong class="order-id">#<?= esc($o['order_code']) ?></strong>
                      <div style="font-size:12px;font-weight:700;color:var(--ink)">Pickup: <?= esc($o['preferred_pickup_date']) ?></div>
                      <small style="color:var(--muted);font-size:11px">Placed <?= esc(date('M d, Y', strtotime($o['created_at']))) ?></small>
                    </div>
                  </td>
                  <td data-label="Product">
                    <div style="display:flex;align-items:center;gap:10px">
                      <img src="<?= esc($o['photo_url']) ?>" alt="<?= esc($o['product_name']) ?>" class="order-thumb" data-photo-gallery="<?= esc(json_encode($o['photo_urls'] ?? [$o['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                      <div>
                        <strong><?= esc($o['product_name']) ?></strong>
                        <small style="display:block;color:var(--muted);font-size:11px"><?= esc(pricing_method_label($o['pricing_method'])) ?></small>
                      </div>
                    </div>
                  </td>
                  <td data-label="Farmer / Pickup Gate">
                    <div>
                      <strong><?= esc($o['farmer_name']) ?></strong>
                      <a href="tel:<?= esc($o['farmer_phone']) ?>" style="display:block;color:var(--green);font-size:12px;font-weight:600"><?= esc($o['farmer_phone']) ?></a>
                      <small style="color:var(--muted);font-size:11px"><?= esc($o['pickup_address']) ?></small>
                    </div>
                  </td>
                  <td data-label="Qty / Total">
                    <div>
                      <strong><?= (int) $o['quantity_ordered'] ?> <?= esc($o['unit_label']) ?></strong>
                      <?php if ($o['weight_kg_snapshot']): ?>
                        <small style="display:block;color:var(--muted);font-size:11px"><?= number_format((float) $o['weight_kg_snapshot'], 1) ?> kg/hd &times; <?= format_php((float) $o['unit_price_snapshot']) ?>/kg</small>
                      <?php endif; ?>
                      <strong style="display:block;color:var(--green);font-size:15px"><?= format_php((float) $o['total_amount']) ?></strong>
                    </div>
                  </td>
                  <td data-label="Progress" class="no-label-flex">
                    <span class="status-pill <?= $pillClass ?>"><?= esc(ucfirst($st)) ?></span>
                    <?php if (! empty($o['farmer_decision_note'])): ?>
                      <small style="display:block;color:var(--muted);font-size:11px;margin-top:4px"><?= esc($o['farmer_decision_note']) ?></small>
                    <?php endif; ?>
                    <?php if (in_array($st, ['pending', 'accepted', 'completed'], true)): ?>
                      <div style="min-width:220px;margin-top:8px">
                        <?= view('partials/order_stepper', ['order' => $o]) ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td data-label="Actions">
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                      <a href="<?= site_url('supplier/chat?order_id=' . $o['id']) ?>" class="btn btn-sm btn-secondary">Chat</a>

                      <?php if ($st === 'pending'): ?>
                        <form method="post" action="<?= site_url('supplier/orders/cancel/' . $o['id']) ?>" onsubmit="return confirm('Cancel this pending order and restore farmer stock?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-danger">Cancel</button>
                        </form>
                      <?php elseif ($st === 'accepted' && (int) $o['current_step'] >= 3): ?>
                        <form method="post" action="<?= site_url('supplier/orders/confirm/' . $o['id']) ?>">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-primary">&#10003; Confirm Pickup Collected</button>
                        </form>
                      <?php elseif ($st === 'completed' && empty($o['rating_id'])): ?>
                        <button type="button" class="btn btn-sm btn-primary" onclick='openRateModal(<?= (int) $o["id"] ?>, <?= json_encode($o["order_code"]) ?>, <?= json_encode($o["product_name"]) ?>, <?= json_encode($o["farmer_name"]) ?>)'>&#9733; Rate</button>
                      <?php elseif ($st === 'completed' && ! empty($o['rating_id'])): ?>
                        <span class="status-pill status-active">Rated <?= (int) $o['product_rating'] ?>/5 &bull; <?= (int) $o['farmer_rating'] ?>/5</span>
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

<!-- RATE ORDER MODAL -->
<div class="modal-backdrop hidden" id="ratingModal">
  <div class="modal-box" style="max-width:460px">
    <div class="modal-head">
      <div>
        <h2>Rate Product &amp; Farmer</h2>
        <small id="rateOrderSub" style="color:var(--muted);font-size:12px"></small>
      </div>
      <button type="button" class="modal-close" data-close-modal>&times;</button>
    </div>
    <form method="post" id="rateForm" action="">
      <?= csrf_field() ?>
      <div class="modal-body">
        <div class="form-group">
          <label for="rateProd">Product Rating (1–5)</label>
          <select name="product_rating" id="rateProd" required>
            <option value="5">5 — Excellent Quality</option>
            <option value="4">4 — Good Quality</option>
            <option value="3">3 — Satisfactory</option>
            <option value="2">2 — Fair</option>
            <option value="1">1 — Poor</option>
          </select>
        </div>
        <div class="form-group">
          <label for="rateProdComment">Product Comment (optional)</label>
          <textarea name="product_comment" id="rateProdComment" placeholder="How was the product quality?"></textarea>
        </div>
        <div class="form-group">
          <label for="rateFarm">Farmer Rating (1–5)</label>
          <select name="farmer_rating" id="rateFarm" required>
            <option value="5">5 — Very Helpful &amp; Ready</option>
            <option value="4">4 — Good Pickup Experience</option>
            <option value="3">3 — Satisfactory</option>
            <option value="2">2 — Delayed</option>
            <option value="1">1 — Poor Experience</option>
          </select>
        </div>
        <div class="form-group">
          <label for="rateFarmComment">Farmer Comment (optional)</label>
          <textarea name="farmer_comment" id="rateFarmComment" placeholder="How was the farm-gate pickup coordination?"></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Submit Rating</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openRateModal(orderId, code, item, farmer) {
    document.getElementById('rateForm').action = '<?= site_url('supplier/orders/rate/') ?>' + orderId;
    document.getElementById('rateOrderSub').textContent = 'Order #' + code + ' • ' + item + ' (' + farmer + ')';
    openModal('ratingModal');
  }

  function exportSupplierOrdersPDF() {
    var rows = <?= json_encode(array_map(fn ($o) => [
        $o['order_code'],
        $o['product_name'],
        $o['farmer_name'],
        $o['quantity_ordered'] . ' ' . $o['unit_label'],
        'PHP ' . number_format((float) $o['total_amount'], 2),
        $o['preferred_pickup_date'],
        'Supplier Pickup',
        ucfirst($o['order_status']),
    ], $orders)) ?>;
    if (!rows.length) { showToast('No orders to export.', 'error'); return; }
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFillColor(22, 51, 82);
    doc.rect(0, 0, 297, 20, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(13);
    doc.text('A.N.I.H.A.N. — Supplier Pickup Orders Report', 14, 13);
    doc.autoTable({
      startY: 25,
      head: [['Order #', 'Product', 'Farmer', 'Quantity', 'Total', 'Pickup Date', 'Mode', 'Status']],
      body: rows,
      headStyles: { fillColor: [22, 51, 82] }
    });
    doc.save('ANIHAN_Supplier_Orders.pdf');
  }
</script>
