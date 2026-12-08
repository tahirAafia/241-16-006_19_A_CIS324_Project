<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
require_once __DIR__ . '/../app/models/Library.php';
Auth::requireLogin();
$user = Auth::user();
$lib = new Library();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $lib->cancelReservation((int)$_POST['id'], $user['id']);
    $msg = 'Reservation cancelled.';
}
$items = $lib->userReservations($user['id']);
$pageTitle = 'My Reservations';
require __DIR__ . '/../app/views/layouts/header.php';
?>
<?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
<div class="card">
  <div class="card-h"><h2>Hold queue</h2></div>
  <div class="card-b table-wrap">
    <?php if (!$items): ?><div class="empty">No reservations. When a book is unavailable, use Reserve on the catalog.</div>
    <?php else: ?>
    <table>
      <thead><tr><th>Book</th><th>Author</th><th>Reserved</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($items as $r): ?>
        <tr>
          <td><?= e($r['title']) ?></td>
          <td><?= e($r['author']) ?></td>
          <td><?= e(substr($r['reserved_at'], 0, 16)) ?></td>
          <td><span class="badge <?= $r['status']==='ready'?'b-green':($r['status']==='waiting'?'b-blue':'b-gray') ?>"><?= e(ucfirst($r['status'])) ?></span></td>
          <td>
            <?php if (in_array($r['status'], ['waiting','ready'])): ?>
            <form method="post" style="display:inline">
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-outline btn-sm" type="submit">Cancel</button>
            </form>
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
