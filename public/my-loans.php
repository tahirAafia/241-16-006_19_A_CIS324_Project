<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
require_once __DIR__ . '/../app/models/Library.php';
Auth::requireLogin();
$user = Auth::user();
$lib = new Library();
$lib->markOverdue();

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'renew') {
    $loanId = (int)($_POST['loan_id'] ?? 0);
    $r = $lib->renewLoan($loanId, $user['id']);
    $msg = $r['msg'];
    $msgType = $r['ok'] ? 'ok' : 'err';
}

$loans = $lib->userLoans($user['id']);
$pageTitle = 'My Loans';
require __DIR__ . '/../app/views/layouts/header.php';
?>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-h"><h2>Borrowing history</h2></div>
  <div class="card-b table-wrap">
    <?php if (!$loans): ?>
      <div class="empty">No loans yet. <a href="<?= url('books.php') ?>">Browse catalog</a></div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Book</th>
          <th>Author</th>
          <th>Loan date</th>
          <th>Due</th>
          <th>Returned</th>
          <th>Renewals</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($loans as $l):
        $st = $l['status'];
        if ($st === 'active' && $l['due_date'] < date('Y-m-d')) $st = 'overdue';
        $badge = match($st) {
          'returned' => 'b-green',
          'overdue'  => 'b-red',
          'lost', 'damaged' => 'b-red',
          default => 'b-blue'
        };
        $canRenew = in_array($st, ['active', 'overdue'], true) && (int)$l['renewed_count'] < 2;
      ?>
        <tr>
          <td><?= e($l['title']) ?></td>
          <td><?= e($l['author']) ?></td>
          <td><?= e($l['loan_date']) ?></td>
          <td><?= e($l['due_date']) ?></td>
          <td><?= e($l['return_date'] ?? '—') ?></td>
          <td><?= (int)$l['renewed_count'] ?> / 2</td>
          <td><span class="badge <?= $badge ?>"><?= e(ucfirst($st)) ?></span></td>
          <td>
            <?php if ($canRenew): ?>
              <form method="post" style="display:inline">
                <input type="hidden" name="action" value="renew">
                <input type="hidden" name="loan_id" value="<?= (int)$l['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm"
                        data-confirm="Renew this loan for another 14 days?">
                  Renew
                </button>
              </form>
            <?php else: ?>
              <span class="muted">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../app/views/layouts/footer.php'; ?>
