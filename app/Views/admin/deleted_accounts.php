<div class="page-wrap">
  <div class="portal-hero hero-admin">
    <div class="hero-badge">Municipal Account Administration</div>
    <h1>Deleted Accounts</h1>
    <p>Soft-deleted farmer, supplier, and Agri-Worker accounts are retained in the database. Restore an account to return it to the municipal registry.</p>
    <div class="quick-actions">
      <a href="<?= site_url('admin/accounts') ?>" class="btn btn-secondary">&larr; Back to Accounts</a>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Deleted User Accounts (<?= count($deletedAccounts) ?>)</h2>
    </div>
    <div class="panel-body" style="padding:0">
      <?php if (empty($deletedAccounts)): ?>
        <div style="padding:32px;text-align:center;color:var(--muted)">There are no deleted user accounts.</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table mobile-cards-table">
            <thead>
              <tr>
                <th>User &amp; ID</th>
                <th>Role</th>
                <th>Contact</th>
                <th>Barangay</th>
                <th>Deleted On</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($deletedAccounts as $account): ?>
                <tr>
                  <td data-label="User">
                    <strong><?= esc($account['full_name']) ?></strong>
                    <small style="display:block;color:var(--muted)">ID: <?= esc($account['user_code']) ?></small>
                  </td>
                  <td data-label="Role"><?= esc($account['role_name']) ?></td>
                  <td data-label="Contact">
                    <?= esc($account['mobile_number']) ?>
                    <small style="display:block;color:var(--muted)"><?= esc($account['email']) ?></small>
                  </td>
                  <td data-label="Barangay"><?= esc($account['barangay_name']) ?></td>
                  <td data-label="Deleted On"><?= esc($account['deleted_at']) ?></td>
                  <td data-label="Action">
                    <form method="post" action="<?= site_url('admin/accounts/restore/' . $account['id']) ?>" onsubmit="return confirm('Restore this account?')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-primary">Restore Account</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
