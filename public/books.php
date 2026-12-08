<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
require_once __DIR__ . '/../app/models/Library.php';
Auth::requireLogin();
$user = Auth::user();
$lib = new Library();
$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookId = (int)($_POST['book_id'] ?? 0);
    if ($action === 'borrow') {
        $r = $lib->borrow($user['id'], $bookId);
        $msg = $r['msg']; $msgType = $r['ok'] ? 'ok' : 'err';
    } elseif ($action === 'reserve') {
        $r = $lib->reserve($user['id'], $bookId);
        $msg = $r['msg']; $msgType = $r['ok'] ? 'ok' : 'err';
    } elseif ($action === 'wish') {
        $r = $lib->toggleWishlist($user['id'], $bookId);
        $msg = $r['msg']; $msgType = 'ok';
    }
}

$q = trim($_GET['q'] ?? '');
$genreId = (int)($_GET['genre'] ?? 0) ?: null;
$avail = isset($_GET['available']);
$books = $lib->searchBooks($q, $genreId, $avail);
$genres = $lib->genres();
$pageTitle = 'Browse Books';
require __DIR__ . '/../app/views/layouts/header.php';
?>

<?php if ($msg): ?><div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div><?php endif; ?>

<div class="card">
  <div class="card-h">
    <h2>Browse Books</h2>
  </div>
  <div class="card-b">

    <!-- Single clean search + filters -->
    <div style="margin-bottom:1.25rem">
      <input type="search" id="live-search" class="form-control"
             placeholder="Search by title, author or ISBN…"
             value="<?= e($q) ?>"
             style="max-width:480px;margin-bottom:.75rem">

      <form method="get" class="filters" style="margin-bottom:0">
        <select name="genre" class="form-control" onchange="this.form.submit()">
          <option value="">All genres</option>
          <?php foreach ($genres as $g): ?>
            <option value="<?= (int)$g['id'] ?>" <?= $genreId == $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <label class="flex items-center gap-1" style="font-size:.9rem">
          <input type="checkbox" name="available" value="1" <?= $avail ? 'checked' : '' ?> onchange="this.form.submit()"> Available only
        </label>
        <?php if ($q || $genreId || $avail): ?>
          <a href="<?= url('books.php') ?>" class="btn btn-outline btn-sm">Clear filters</a>
        <?php endif; ?>
      </form>
    </div>

    <!-- Live results from JSON API (main view) -->
    <div id="api-results">
      <div class="muted">Loading catalog…</div>
    </div>

  </div>
</div>

<?php require __DIR__ . '/../app/views/layouts/footer.php'; ?>
