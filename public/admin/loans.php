<?php
require_once __DIR__ . '/../../app/controllers/Auth.php';
require_once __DIR__ . '/../../app/models/Library.php';
Auth::requireRole(['admin', 'librarian']);
$lib = new Library();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'return') {
    $r = $lib->returnLoan((int)$_POST['loan_id']);
    $msg = $r['msg'];
}
$status = $_GET['status'] ?? null;
$loans = $lib->allLoans($status ?: null);
$pageTitle = 'All Loans';
require __DIR__ . '/../../app/views/layouts/header.php';
?>
<?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
<div class="card">
  <div class="card-h">
    <h2>Loans</h2>
    <div class="flex gap-1">
      <a href="<?= url('admin/loans.php') ?>" class="btn btn-outline btn-sm">All</a>
      <a href="<?= url('admin/loans.php?status=active') ?>" class="btn btn-outline btn-sm">Active</a>
      <a href="<?= url('admin/loans.php?status=overdue') ?>" class="btn btn-outline btn-sm">Overdue</a>
      <a href="<?= url('admin/loans.php?status=returned') ?>" class="btn btn-outline btn-sm">Returned</a>
    </div>
  </div>
  <div class="card-b table-wrap">
    <table>
      <thead><tr><th>Member</th><th>Book</th><th>Loan</th><th>Due</th><th>Returned</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($loans as $l):
        $st = $l['status'];
        if ($st === 'active' && $l['due_date'] < date('Y-m-d')) $st = 'overdue';
      ?>
        <tr>
          <td><?= e($l['full_name']) ?><div class="text-muted" style="font-size:.8rem"><?= e($l['email']) ?></div></td>
          <td><?= e($l['title']) ?></td>
          <td><?= e($l['loan_date']) ?></td>
          <td><?= e($l['due_date']) ?></td>
          <td><?= e($l['return_date'] ?? '—') ?></td>
          <td><span class="badge <?= $st==='overdue'?'b-red':($st==='returned'?'b-green':'b-blue') ?>"><?= e(ucfirst($st)) ?></span></td>
          <td>
            <?php if (in_array($l['status'], ['active','overdue'])): ?>
            <form method="post" style="display:inline">
              <input type="hidden" name="action" value="return">
              <input type="hidden" name="loan_id" value="<?= (int)$l['id'] ?>">
              <button class="btn btn-primary btn-sm" type="submit">Return</button>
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
