<?php
require_once __DIR__ . '/../../app/controllers/Auth.php';
require_once __DIR__ . '/../../app/models/Library.php';
Auth::requireRole(['admin', 'librarian']);
$lib = new Library();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay') {
    $r = $lib->payFine((int)$_POST['fine_id'], null, 'cash'); // staff marks as cash by default
    $msg = $r['msg'];
}
$status = $_GET['status'] ?? null;
$fines = $lib->allFines($status ?: null);
$pageTitle = 'Fines';
require __DIR__ . '/../../app/views/layouts/header.php';
?>
<?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
<div class="card">
  <div class="card-h">
    <h2>Fine records</h2>
    <div class="flex gap-1">
      <a href="<?= url('admin/fines.php') ?>" class="btn btn-outline btn-sm">All</a>
      <a href="<?= url('admin/fines.php?status=unpaid') ?>" class="btn btn-outline btn-sm">Unpaid</a>
      <a href="<?= url('admin/fines.php?status=partial') ?>" class="btn btn-outline btn-sm">Partial</a>
      <a href="<?= url('admin/fines.php?status=paid') ?>" class="btn btn-outline btn-sm">Paid</a>
    </div>
  </div>
  <div class="card-b table-wrap">
    <table>
      <thead>
        <tr>
          <th>Member</th>
          <th>Book</th>
          <th>Amount</th>
          <th>Paid</th>
          <th>Method</th>
          <th>Reason</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($fines as $f): ?>
        <tr>
          <td><?= e($f['full_name']) ?></td>
          <td><?= e($f['title']) ?></td>
          <td>৳<?= number_format($f['amount'], 2) ?></td>
          <td>৳<?= number_format($f['paid_amount'], 2) ?></td>
          <td><?= e($f['payment_method'] ? ucfirst($f['payment_method']) : '—') ?></td>
          <td><?= e(ucfirst($f['reason'])) ?></td>
          <td>
            <span class="badge <?= $f['status']==='paid'?'b-green':($f['status']==='partial'?'b-gold':'b-red') ?>">
              <?= e(ucfirst($f['status'])) ?>
            </span>
          </td>
          <td>
            <?php if ($f['status'] !== 'paid'): ?>
            <form method="post" style="display:inline">
              <input type="hidden" name="action" value="pay">
              <input type="hidden" name="fine_id" value="<?= (int)$f['id'] ?>">
              <button class="btn btn-primary btn-sm" type="submit">Mark paid (Cash)</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../app/views/layouts/footer.php'; ?>
