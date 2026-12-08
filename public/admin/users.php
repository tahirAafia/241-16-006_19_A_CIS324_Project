<?php
require_once __DIR__ . '/../../app/controllers/Auth.php';
require_once __DIR__ . '/../../app/models/Library.php';
Auth::requireRole(['admin']);
$lib = new Library();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $lib->updateUser((int)$_POST['user_id'], [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'role' => $_POST['role'] ?? 'member',
        'status' => $_POST['status'] ?? 'active',
    ]);
    $msg = 'User updated.';
}
$users = $lib->users();
$pageTitle = 'Users';
require __DIR__ . '/../../app/views/layouts/header.php';
?>
<?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
<div class="card">
  <div class="card-h"><h2>User management</h2></div>
  <div class="card-b table-wrap">
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['full_name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge b-gold"><?= e(ucfirst($u['role'])) ?></span></td>
          <td><span class="badge <?= $u['status']==='active'?'b-green':'b-red' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
          <td><?= e(substr($u['created_at'], 0, 10)) ?></td>
          <td>
            <button class="btn btn-outline btn-sm" type="button" onclick="document.getElementById('e<?= (int)$u['id'] ?>').classList.toggle('hidden')">Edit</button>
          </td>
        </tr>
        <tr id="e<?= (int)$u['id'] ?>" class="hidden">
          <td colspan="6">
            <form method="post" style="padding:1rem;background:var(--bg);border-radius:10px">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
              <div class="form-row">
                <div class="form-group"><label>Name</label><input name="full_name" class="form-control" value="<?= e($u['full_name']) ?>"></div>
                <div class="form-group"><label>Email</label><input name="email" class="form-control" value="<?= e($u['email']) ?>"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Role</label>
                  <select name="role" class="form-control">
                    <?php foreach (['member','librarian','admin'] as $role): ?>
                      <option value="<?= $role ?>" <?= $u['role']===$role?'selected':'' ?>><?= ucfirst($role) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group"><label>Status</label>
                  <select name="status" class="form-control">
                    <?php foreach (['active','inactive','suspended'] as $st): ?>
                      <option value="<?= $st ?>" <?= $u['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <button class="btn btn-primary btn-sm" type="submit">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../app/views/layouts/footer.php'; ?>
