<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
require_once __DIR__ . '/../app/models/Library.php';
Auth::requireLogin();
$user = Auth::user();
$lib = new Library();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove') {
    $lib->toggleWishlist($user['id'], (int)$_POST['book_id']);
}
$items = $lib->userWishlist($user['id']);
$pageTitle = 'Wishlist';
require __DIR__ . '/../app/views/layouts/header.php';
?>
<div class="card">
  <div class="card-h"><h2>Saved books</h2></div>
  <div class="card-b">
    <?php if (!$items): ?><div class="empty">Wishlist is empty. Add books from the catalog.</div>
    <?php else: ?>
    <div class="book-grid">
      <?php foreach ($items as $b): ?>
        <div class="book-card">
          <h3><?= e($b['title']) ?></h3>
          <div class="meta"><?= e($b['author']) ?></div>
          <div>
            <?php if ($b['available_copies'] > 0): ?><span class="badge b-green">Available</span>
            <?php else: ?><span class="badge b-gray">Unavailable</span><?php endif; ?>
          </div>
          <div class="actions">
            <a href="<?= url('books.php?q=' . urlencode($b['title'])) ?>" class="btn btn-primary btn-sm">View</a>
            <form method="post" style="display:inline">
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="book_id" value="<?= (int)$b['book_id'] ?>">
              <button class="btn btn-outline btn-sm" type="submit">Remove</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../app/views/layouts/footer.php'; ?>
