<?php
require_once __DIR__ . '/../../app/controllers/Auth.php';
require_once __DIR__ . '/../../app/models/Library.php';
Auth::requireRole(['admin', 'librarian']);
$lib = new Library();
$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $ok = $lib->saveBook([
            'isbn' => trim($_POST['isbn'] ?? ''),
            'title' => trim($_POST['title'] ?? ''),
            'author' => trim($_POST['author'] ?? ''),
            'genre_id' => (int)($_POST['genre_id'] ?? 0) ?: null,
            'description' => trim($_POST['description'] ?? ''),
            'total_copies' => (int)($_POST['total_copies'] ?? 1),
        ]);
        $msg = $ok ? 'Book added.' : 'Failed to add.';
        if (!$ok) $err = $msg;
    } elseif ($action === 'delete') {
        $lib->deleteBook((int)$_POST['book_id']);
        $msg = 'Book deleted.';
    }
}
$books = $lib->searchBooks('', null, false, 100);
$genres = $lib->genres();
$pageTitle = 'Manage Books';
require __DIR__ . '/../../app/views/layouts/header.php';
?>
<?php if ($msg): ?><div class="alert alert-<?= $err ? 'err' : 'ok' ?>"><?= e($msg) ?></div><?php endif; ?>
<div class="card mb-2">
  <div class="card-h"><h2>Add book</h2></div>
  <div class="card-b">
    <form method="post">
      <input type="hidden" name="action" value="add">
      <div class="form-row">
        <div class="form-group"><label>Title *</label><input name="title" class="form-control" required></div>
        <div class="form-group"><label>Author *</label><input name="author" class="form-control" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>ISBN</label><input name="isbn" class="form-control"></div>
        <div class="form-group"><label>Genre</label>
          <select name="genre_id" class="form-control">
            <option value="">—</option>
            <?php foreach ($genres as $g): ?><option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Copies</label><input type="number" name="total_copies" class="form-control" value="1" min="1"></div>
        <div class="form-group"><label>Description</label><input name="description" class="form-control"></div>
      </div>
      <button class="btn btn-primary" type="submit">Save book</button>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-h"><h2>All books</h2></div>
  <div class="card-b table-wrap">
    <table>
      <thead><tr><th>Title</th><th>Author</th><th>Genre</th><th>Copies</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($books as $b): ?>
        <tr>
          <td><?= e($b['title']) ?></td>
          <td><?= e($b['author']) ?></td>
          <td><?= e($b['genre_name'] ?? '—') ?></td>
          <td><?= (int)$b['available_copies'] ?> / <?= (int)$b['total_copies'] ?></td>
          <td>
            <form method="post" style="display:inline" data-confirm="Delete this book?">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="book_id" value="<?= (int)$b['id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../app/views/layouts/footer.php'; ?>
