<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
require_once __DIR__ . '/../app/models/Library.php';
Auth::requireLogin();
$user = Auth::user();
$lib = new Library();
$lib->markOverdue();
$stats = $lib->stats();
$pageTitle = 'Dashboard';
require __DIR__ . '/../app/views/layouts/header.php';
?>

<?php if (Auth::isStaff()): ?>
  <div class="stats">
    <div class="stat"><div class="lbl">Total Books</div><div class="val"><?= $stats['books'] ?></div></div>
    <div class="stat green"><div class="lbl">Available</div><div class="val"><?= $stats['available'] ?></div></div>
    <div class="stat"><div class="lbl">Active Loans</div><div class="val"><?= $stats['active_loans'] ?></div></div>
    <div class="stat red"><div class="lbl">Overdue</div><div class="val"><?= $stats['overdue'] ?></div></div>
    <div class="stat"><div class="lbl">Users</div><div class="val"><?= $stats['users'] ?></div></div>
    <div class="stat gold"><div class="lbl">Unpaid Fines</div><div class="val">৳<?= number_format($stats['unpaid_fines'], 2) ?></div></div>
    <div class="stat"><div class="lbl">Reservations</div><div class="val"><?= $stats['pending_reservations'] ?></div></div>
  </div>
  <div class="card">
    <div class="card-h"><h2>Recent active loans</h2><a href="<?= url('admin/loans.php') ?>" class="btn btn-outline btn-sm">View all</a></div>
    <div class="card-b table-wrap">
      <?php $loans = $lib->allLoans(); $loans = array_slice(array_filter($loans, fn($l) => in_array($l['status'], ['active','overdue'])), 0, 8); ?>
      <?php if (!$loans): ?><div class="empty">No active loans.</div>
      <?php else: ?>
      <table>
        <thead><tr><th>Member</th><th>Book</th><th>Due</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($loans as $l): ?>
          <tr>
            <td><?= e($l['full_name']) ?></td>
            <td><?= e($l['title']) ?></td>
            <td><?= e($l['due_date']) ?></td>
            <td><span class="badge <?= $l['status']==='overdue'||($l['status']==='active'&&$l['due_date']<date('Y-m-d')) ? 'b-red' : 'b-blue' ?>"><?= e(ucfirst($l['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <?php
    $myLoans = $lib->userLoans($user['id']);
    $active  = array_filter($myLoans, fn($l) => in_array($l['status'], ['active','overdue']));
    $overdue = array_filter($myLoans, fn($l) => $l['status'] === 'overdue' || ($l['status'] === 'active' && $l['due_date'] < date('Y-m-d')));
    $fines   = $lib->userFines($user['id']);
    $unpaid  = array_filter($fines, fn($f) => $f['status'] !== 'paid');
    $fineTotal = array_sum(array_map(fn($f) => $f['amount'] - $f['paid_amount'], $unpaid));
    $res = $lib->userReservations($user['id']);
    $pendingRes = array_filter($res, fn($r) => in_array($r['status'], ['waiting','ready']));
  ?>

  <!-- Alert banners for realism -->
  <?php if (count($overdue) > 0): ?>
    <div class="alert alert-err" style="margin-bottom:1rem">
      <strong>Overdue notice:</strong> You have <?= count($overdue) ?> overdue book(s).
      Please return or renew them as soon as possible to avoid additional fines.
      <a href="<?= url('my-loans.php') ?>" style="margin-left:.5rem">View loans →</a>
    </div>
  <?php endif; ?>

  <?php if ($fineTotal > 0): ?>
    <div class="alert alert-err" style="margin-bottom:1rem">
      <strong>Fine pending:</strong> You have ৳<?= number_format($fineTotal, 2) ?> outstanding.
      <a href="<?= url('my-fines.php') ?>" style="margin-left:.5rem">Pay now →</a>
    </div>
  <?php endif; ?>

  <div class="stats">
    <div class="stat"><div class="lbl">Active Loans</div><div class="val"><?= count($active) ?></div></div>
    <div class="stat red"><div class="lbl">Overdue</div><div class="val"><?= count($overdue) ?></div></div>
    <div class="stat"><div class="lbl">Reservations</div><div class="val"><?= count($pendingRes) ?></div></div>
    <div class="stat red"><div class="lbl">Outstanding Fines</div><div class="val">৳<?= number_format($fineTotal, 2) ?></div></div>
  </div>

  <!-- Active loans -->
  <div class="card" style="margin-bottom:1.25rem">
    <div class="card-h"><h2>My active loans</h2><a href="<?= url('my-loans.php') ?>" class="btn btn-outline btn-sm">View all</a></div>
    <div class="card-b table-wrap">
      <?php if (!$active): ?>
        <div class="empty">No active loans. <a href="<?= url('books.php') ?>">Browse books</a></div>
      <?php else: ?>
      <table>
        <thead><tr><th>Book</th><th>Borrowed</th><th>Due</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($active as $l):
          $isOver = $l['status']==='overdue' || $l['due_date'] < date('Y-m-d');
        ?>
          <tr>
            <td><?= e($l['title']) ?></td>
            <td><?= e($l['loan_date']) ?></td>
            <td><?= e($l['due_date']) ?></td>
            <td><span class="badge <?= $isOver ? 'b-red' : 'b-blue' ?>"><?= $isOver ? 'Overdue' : 'Active' ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Fine history preview -->
  <div class="card">
    <div class="card-h">
      <h2>Fine status</h2>
      <a href="<?= url('my-fines.php') ?>" class="btn btn-outline btn-sm">Full history</a>
    </div>
    <div class="card-b table-wrap">
      <?php if (empty($fines)): ?>
        <div class="empty">No fines on your account. Keep returning books on time!</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Book</th>
              <th>Reason</th>
              <th>Amount</th>
              <th>Paid</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach (array_slice($fines, 0, 5) as $f): ?>
            <tr>
              <td><?= e($f['title']) ?></td>
              <td><?= e(ucfirst($f['reason'])) ?></td>
              <td>৳<?= number_format($f['amount'], 2) ?></td>
              <td>৳<?= number_format($f['paid_amount'], 2) ?></td>
              <td>
                <span class="badge <?= $f['status']==='paid'?'b-green':($f['status']==='partial'?'b-gold':'b-red') ?>">
                  <?= e(ucfirst($f['status'])) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php if (count($fines) > 5): ?>
          <p class="muted" style="margin-top:.75rem;font-size:.9rem">Showing latest 5. <a href="<?= url('my-fines.php') ?>">See all</a></p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../app/views/layouts/footer.php'; ?>
