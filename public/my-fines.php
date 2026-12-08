<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
require_once __DIR__ . '/../app/models/Library.php';
Auth::requireLogin();
$user = Auth::user();
$lib = new Library();

$msg = '';
$msgType = '';

// Member pays their own fine
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay') {
    $fineId = (int)($_POST['fine_id'] ?? 0);
    $method = trim($_POST['payment_method'] ?? 'cash');
    $r = $lib->payFine($fineId, null, $method, $user['id']);
    $msg = $r['msg'];
    $msgType = $r['ok'] ? 'ok' : 'err';
}

$allFines    = $lib->userFines($user['id']);
$outstanding = array_filter($allFines, fn($f) => $f['status'] !== 'paid');
$history     = $lib->userPaymentHistory($user['id']);

$owing = array_sum(array_map(
    fn($f) => (float)$f['amount'] - (float)$f['paid_amount'],
    $outstanding
));

$pageTitle = 'My Fines';
require __DIR__ . '/../app/views/layouts/header.php';
?>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div>
<?php endif; ?>

<div class="stats">
  <div class="stat red">
    <div class="lbl">Outstanding</div>
    <div class="val">৳<?= number_format($owing, 2) ?></div>
  </div>
  <div class="stat green">
    <div class="lbl">Payments Made</div>
    <div class="val"><?= count($history) ?></div>
  </div>
</div>

<!-- ===================== OUTSTANDING FINES ===================== -->
<div class="card" style="margin-bottom:1.5rem">
  <div class="card-h">
    <h2>Outstanding Fines</h2>
    <?php if ($owing > 0): ?>
      <span class="badge b-red">Action required</span>
    <?php endif; ?>
  </div>
  <div class="card-b table-wrap">
    <?php if (empty($outstanding)): ?>
      <div class="empty">No outstanding fines. Great job!</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Book</th>
            <th>Reason</th>
            <th>Amount</th>
            <th>Already Paid</th>
            <th>Remaining</th>
            <th>Pay</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($outstanding as $f): 
          $remaining = (float)$f['amount'] - (float)$f['paid_amount'];
        ?>
          <tr>
            <td><?= e($f['title']) ?></td>
            <td><?= e(ucfirst($f['reason'])) ?></td>
            <td>৳<?= number_format($f['amount'], 2) ?></td>
            <td>৳<?= number_format($f['paid_amount'], 2) ?></td>
            <td><strong>৳<?= number_format($remaining, 2) ?></strong></td>
            <td>
              <form method="post" style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap">
                <input type="hidden" name="action" value="pay">
                <input type="hidden" name="fine_id" value="<?= (int)$f['id'] ?>">
                <select name="payment_method" class="form-control" style="width:auto;min-width:120px" required>
                  <option value="bkash">bKash</option>
                  <option value="nagad">Nagad</option>
                  <option value="card">Card</option>
                  <option value="bank">Bank Transfer</option>
                  <option value="cash">Cash (at desk)</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm"
                        data-confirm="Confirm payment of ৳<?= number_format($remaining, 2) ?>?">
                  Pay Now
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <div style="margin-top:1.25rem;padding:1rem;background:var(--card);border:1px solid var(--border);border-radius:var(--radius)">
        <strong>Supported payment methods</strong>
        <ul style="margin:.5rem 0 0 1.2rem;color:var(--muted);font-size:.95rem">
          <li><strong>bKash / Nagad</strong> – Mobile financial services (most popular among students)</li>
          <li><strong>Card</strong> – Debit / Credit card</li>
          <li><strong>Bank Transfer</strong> – Direct bank deposit</li>
          <li><strong>Cash</strong> – Pay at the library circulation desk</li>
        </ul>
        <p style="margin-top:.75rem;font-size:.9rem;color:var(--muted)">
          This is a demonstration system. Choosing a digital method simulates a successful payment.
          In production these would connect to real gateways (bKash API, SSLCommerz, etc.).
        </p>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- ===================== PAYMENT HISTORY ===================== -->
<div class="card">
  <div class="card-h">
    <h2>Payment History</h2>
    <span class="badge b-gold"><?= count($history) ?> record(s)</span>
  </div>
  <div class="card-b table-wrap">
    <?php if (empty($history)): ?>
      <div class="empty">No payments recorded yet.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Book</th>
            <th>Reason</th>
            <th>Total Fine</th>
            <th>Amount Paid</th>
            <th>Method</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><?= e($h['paid_at'] ?: substr($h['created_at'], 0, 10)) ?></td>
            <td><?= e($h['title']) ?></td>
            <td><?= e(ucfirst($h['reason'])) ?></td>
            <td>৳<?= number_format($h['amount'], 2) ?></td>
            <td>৳<?= number_format($h['paid_amount'], 2) ?></td>
            <td>
              <?php
                $method = $h['payment_method'] ?? 'cash';
                $label = [
                  'bkash' => 'bKash',
                  'nagad' => 'Nagad',
                  'card'  => 'Card',
                  'bank'  => 'Bank Transfer',
                  'cash'  => 'Cash'
                ][$method] ?? ucfirst($method);
              ?>
              <span class="badge b-blue"><?= e($label) ?></span>
            </td>
            <td>
              <span class="badge <?= $h['status'] === 'paid' ? 'b-green' : 'b-gold' ?>">
                <?= e(ucfirst($h['status'])) ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../app/views/layouts/footer.php'; ?>
