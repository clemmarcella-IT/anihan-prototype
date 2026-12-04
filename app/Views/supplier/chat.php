<div class="page-wrap">
  <div class="page-header" style="margin-bottom:18px">
    <div class="eyebrow">Communication Center</div>
    <h1>Messages &amp; Farm Pickup Coordination</h1>
    <p>Coordinate preferred pickup dates, farm-gate arrival times, and harvest readiness directly with farmers.</p>
  </div>

  <div class="chat-inbox-grid">
    <aside class="chat-threads-sidebar">
      <div class="chat-threads-head">Order Conversations (<?= count($orders) ?>)</div>
      <div class="chat-thread-list">
        <?php if (empty($orders)): ?>
          <div style="padding:20px;color:var(--muted);font-size:13px">No orders yet. Place a Supplier Pickup order to chat with a farmer.</div>
        <?php else: ?>
          <?php foreach ($orders as $o):
            $isActive = $activeOrder && (int) $activeOrder['id'] === (int) $o['id'];
          ?>
            <a href="<?= site_url('supplier/chat?order_id=' . $o['id']) ?>" class="chat-thread-item <?= $isActive ? 'active' : '' ?>">
              <img class="chat-thread-av" src="<?= esc($o['photo_url']) ?>" alt="<?= esc($o['product_name']) ?>" data-photo-gallery="<?= esc(json_encode($o['photo_urls'] ?? [$o['photo_url']], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
              <div class="chat-thread-info">
                <strong><?= esc($o['farmer_name']) ?></strong>
                <small>#<?= esc($o['order_code']) ?> &bull; <?= esc($o['product_name']) ?></small>
                <small style="color:var(--green);font-weight:600">Pickup: <?= esc($o['preferred_pickup_date']) ?></small>
              </div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </aside>

    <section class="chat-main-area">
      <?php if (! $activeOrder): ?>
        <div style="margin:auto;text-align:center;color:var(--muted);padding:32px">Select an order to open the conversation.</div>
      <?php else: ?>
        <div class="chat-main-head">
          <div>
            <strong style="font-size:15px;display:block"><?= esc($activeOrder['farmer_name']) ?> (<?= esc($activeOrder['product_name']) ?>)</strong>
            <small style="font-size:12px;color:var(--muted)">
              #<?= esc($activeOrder['order_code']) ?> &bull; Pickup: <strong><?= esc($activeOrder['preferred_pickup_date']) ?></strong> &bull;
              Tel: <a href="tel:<?= esc($activeOrder['farmer_phone']) ?>" style="color:var(--green);font-weight:700"><?= esc($activeOrder['farmer_phone']) ?></a>
            </small>
          </div>
          <a href="<?= site_url('supplier/orders') ?>" class="btn btn-sm btn-secondary">View Order</a>
        </div>

        <div class="chat-main-msgs" id="chatMsgsList">
          <?php if (empty($messages)): ?>
            <div style="margin:auto;color:var(--muted);font-size:13px">No messages yet. Say hello to coordinate your pickup!</div>
          <?php else: ?>
            <?php foreach ($messages as $m):
              $isMine = (int) $m['sender_id'] === (int) $user['id'];
            ?>
              <div class="chat-msg <?= $isMine ? 'mine' : 'theirs' ?>">
                <div class="chat-msg-name">
                  <?= $isMine ? 'You (Supplier)' : esc($m['sender_name']) ?> &bull; <?= esc(date('M d, g:i A', strtotime($m['created_at']))) ?>
                </div>
                <div><?= esc($m['message']) ?></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <form class="chat-main-input-bar" method="post" action="<?= site_url('supplier/chat/send') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="order_id" value="<?= (int) $activeOrder['id'] ?>">
          <input type="text" name="message" placeholder="Message farmer about pickup arrival..." required style="flex:1;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px">
          <button type="submit" class="btn btn-primary">Send</button>
        </form>
      <?php endif; ?>
    </section>
  </div>
</div>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var box = document.getElementById('chatMsgsList');
    if (box) box.scrollTop = box.scrollHeight;
  });
</script>
