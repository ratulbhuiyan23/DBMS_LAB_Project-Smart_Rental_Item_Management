<?php
/*
 * rentals.php - Rental list + payment + return + late fine
 * ----------------------------------------------------------
 * Payment flow (manual, gateway nai):
 *   Unpaid  -> customer method + transaction reference dey  -> Pending
 *   Pending -> admin provider er record check kore "Mark Paid" -> Paid
 * Note: classroom demo, tai admin login nai. Real project e admin
 * action gulo login diye protect korte hobe.
 * ----------------------------------------------------------
 */
require "config.php";

// ---------- 1. PAY: customer reference submit (Unpaid -> Pending) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay') {
    $method = $_POST['payment_method'] ?? '';
    $txn    = trim($_POST['transaction_id'] ?? '');
    if (!in_array($method, $PAYMENT_METHODS, true) || $txn === '') {
        go("rentals.php", "Please choose a payment method and enter the transaction ID.", "error");
    }
    try {
        $stmt = $pdo->prepare("UPDATE rentals
            SET payment_method = :m, transaction_id = :t, payment_status = 'Pending'
            WHERE rental_id = :id AND payment_status = 'Unpaid'");
        $stmt->execute([':m' => $method, ':t' => $txn, ':id' => $_POST['id']]);
        go("rentals.php", "Payment reference submitted. An admin will verify it.");
    } catch (PDOException $e) {
        go("rentals.php", "Unable to submit the payment reference.", "error");
    }
}

// ---------- 2. VERIFY: admin Paid kore (Pending -> Paid), admin er id rental e save hoy ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify') {
    try {
        $stmt = $pdo->prepare("UPDATE rentals SET payment_status = 'Paid', verified_by = :admin
            WHERE rental_id = :id AND payment_status = 'Pending'
              AND :admin2 IN (SELECT user_id FROM users WHERE role = 'admin')");
        $stmt->execute([':admin' => $_POST['admin_id'] ?? 0, ':admin2' => $_POST['admin_id'] ?? 0, ':id' => $_POST['id']]);
        if ($stmt->rowCount() > 0) {
            go("rentals.php", "Payment marked as Paid.");
        }
        go("rentals.php", "No pending payment or valid admin was found.", "error");
    } catch (PDOException $e) {
        go("rentals.php", "Unable to update the payment.", "error");
    }
}

// ---------- 3. ACTIVATE: Pending -> Active (payment Paid hole tobei) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'activate') {
    $stmt = $pdo->prepare("UPDATE rentals SET status = 'Active'
        WHERE rental_id = :id AND status = 'Pending' AND payment_status = 'Paid'");
    $stmt->execute([':id' => $_POST['id']]);
    if ($stmt->rowCount() > 0) {
        go("rentals.php", "Rental is now Active.");
    }
    go("rentals.php", "A rental can be activated only after its payment is Paid.", "error");
}

// ---------- 4. RETURN: item ferot (Active -> Returned) + late fine + stock ferot ----------
// Fine = late din x daily rent x quantity x $FINE_RATE (late na hole 0)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'return') {
    try {
        $date = $_POST['actual_return_date'] ?? date('Y-m-d');
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE rentals r
            JOIN items i ON i.item_id = r.item_id
            SET r.status = 'Returned',
                r.actual_return_date = :d1,
                r.fine_amount = GREATEST(DATEDIFF(:d2, r.return_date), 0) * i.daily_rent * r.quantity * :rate
            WHERE r.rental_id = :id AND r.status = 'Active'");
        $stmt->execute([':d1' => $date, ':d2' => $date, ':rate' => $FINE_RATE, ':id' => $_POST['id']]);
        if ($stmt->rowCount() == 0) {
            throw new Exception("No active rental was found.");
        }

        // stock ferot dey
        $pdo->prepare("UPDATE items i JOIN rentals r ON r.item_id = i.item_id
            SET i.stock = i.stock + r.quantity, i.availability = 'Available'
            WHERE r.rental_id = :id")->execute([':id' => $_POST['id']]);

        $pdo->commit();
        go("rentals.php", "Item returned. The late fine has been calculated.");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        go("rentals.php", "Unable to return the item: " . $e->getMessage(), "error");
    }
}

// ---------- 5. CANCEL: Pending/Active rental bad + stock ferot ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE rentals SET status = 'Cancelled'
            WHERE rental_id = :id AND status IN ('Pending', 'Active')");
        $stmt->execute([':id' => $_POST['id']]);
        if ($stmt->rowCount() == 0) {
            throw new Exception("This rental cannot be cancelled.");
        }

        $pdo->prepare("UPDATE items i JOIN rentals r ON r.item_id = i.item_id
            SET i.stock = i.stock + r.quantity, i.availability = 'Available'
            WHERE r.rental_id = :id")->execute([':id' => $_POST['id']]);

        $pdo->commit();
        go("rentals.php", "Rental cancelled and stock restored.");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        go("rentals.php", "Unable to cancel the rental: " . $e->getMessage(), "error");
    }
}

// ---------- 6. LIST ----------
// JOIN users + items. LEFT JOIN: je admin verify korse tar nam (na thakle NULL)
$rentals = $pdo->query("
    SELECT r.*, u.full_name, i.item_name, a.full_name AS admin_name,
           IF(r.status = 'Active' AND r.return_date < CURDATE(), 1, 0) AS is_late
    FROM rentals r
    JOIN users u      ON u.user_id = r.user_id
    JOIN items i      ON i.item_id = r.item_id
    LEFT JOIN users a ON a.user_id = r.verified_by
    ORDER BY r.rental_id
")->fetchAll();
$admins = $pdo->query("SELECT user_id, full_name FROM users WHERE role = 'admin' ORDER BY full_name")->fetchAll();

$pageTitle = "Rentals";
$active    = "rentals";
require "header.php";
?>

<section>
  <div class="page-head">
    <div>
      <h2>Rentals</h2>
      <p class="note">Track every rental, its payment and return. Rental history is kept and cannot be deleted.</p>
    </div>
    <span class="tag">Table · rentals (users + items)</span>
  </div>

  <div class="table-box">
    <table class="dense">
      <tr><th>ID</th><th>Customer</th><th>Item</th><th>Dates</th><th>Total</th><th>Fine</th><th>Status</th><th>Payment</th></tr>

      <?php foreach ($rentals as $r): ?>
        <tr>
          <td class="id"><?= e($r['rental_id']) ?></td>
          <td><strong><?= e($r['full_name']) ?></strong></td>
          <td><?= e($r['item_name']) ?> × <?= e($r['quantity']) ?></td>
          <td>
            <span style="white-space:nowrap"><?= e($r['rental_date']) ?> → <?= e($r['return_date']) ?></span>
            <?php if ($r['actual_return_date']): ?>
              <div class="note">Returned: <?= e($r['actual_return_date']) ?></div>
            <?php endif; ?>
          </td>
          <td class="money">৳ <?= taka($r['total_amount']) ?></td>
          <td class="money"><?= $r['fine_amount'] > 0 ? '৳ ' . taka($r['fine_amount']) : '—' ?></td>

          <!-- Status + action -->
          <td>
            <div class="stack">
              <div>
                <?php
                  $color = ['Pending' => 'yellow', 'Active' => 'green', 'Returned' => 'sage', 'Cancelled' => 'red'][$r['status']];
                ?>
                <span class="badge <?= $color ?>"><?= e($r['status']) ?></span>
                <?php if ($r['is_late']): ?><span class="badge red">Late</span><?php endif; ?>
              </div>

              <?php if ($r['status'] == 'Pending' || $r['status'] == 'Active'): ?>
              <div class="row-actions">
              <?php endif; ?>

              <?php if ($r['status'] == 'Pending'): ?>
                <form method="post" class="inline">
                  <input type="hidden" name="action" value="activate">
                  <input type="hidden" name="id" value="<?= e($r['rental_id']) ?>">
                  <button class="btn btn-small" type="submit">Activate</button>
                </form>
              <?php endif; ?>

              <?php if ($r['status'] == 'Active'): ?>
                <form method="post" class="inline">
                  <input type="hidden" name="action" value="return">
                  <input type="hidden" name="id" value="<?= e($r['rental_id']) ?>">
                  <input type="date" name="actual_return_date" value="<?= date('Y-m-d') ?>" aria-label="Actual return date">
                  <button class="btn btn-small" type="submit">Return</button>
                </form>
              <?php endif; ?>

              <?php if ($r['status'] == 'Pending' || $r['status'] == 'Active'): ?>
                <form method="post" class="inline" onsubmit="return confirm('Cancel this rental?');">
                  <input type="hidden" name="action" value="cancel">
                  <input type="hidden" name="id" value="<?= e($r['rental_id']) ?>">
                  <button class="btn-del" type="submit">Cancel</button>
                </form>
              <?php endif; ?>

              <?php if ($r['status'] == 'Pending' || $r['status'] == 'Active'): ?>
              </div>
              <?php endif; ?>
            </div>
          </td>

          <!-- Payment -->
          <td>
            <div class="stack pay">
              <?php if ($r['payment_status'] == 'Unpaid'): ?>
                <span class="badge red">Unpaid</span>
                <?php if ($r['status'] != 'Cancelled'): ?>
                  <form method="post" class="inline">
                    <input type="hidden" name="action" value="pay">
                    <input type="hidden" name="id" value="<?= e($r['rental_id']) ?>">
                    <select name="payment_method" aria-label="Payment method">
                      <?php foreach ($PAYMENT_METHODS as $m): ?>
                        <option><?= e($m) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input type="text" name="transaction_id" placeholder="Transaction ID" aria-label="Transaction ID" required>
                    <button class="btn btn-small" type="submit">Submit</button>
                  </form>
                <?php endif; ?>

              <?php elseif ($r['payment_status'] == 'Pending'): ?>
                <div>
                  <span class="badge yellow">Pending</span>
                  <div class="note"><?= e($r['payment_method']) ?> · <?= e($r['transaction_id']) ?></div>
                </div>
                <form method="post" class="inline">
                  <input type="hidden" name="action" value="verify">
                  <input type="hidden" name="id" value="<?= e($r['rental_id']) ?>">
                  <select name="admin_id" aria-label="Verified by (admin)">
                    <?php foreach ($admins as $a): ?>
                      <option value="<?= e($a['user_id']) ?>"><?= e($a['full_name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-small" type="submit" onclick="return confirm('Confirm that this payment has been verified?');">Mark as Paid</button>
                </form>

              <?php else: ?>
                <div>
                  <span class="badge green">Paid</span>
                  <div class="note"><?= e($r['payment_method']) ?> · <?= e($r['transaction_id']) ?></div>
                  <div class="note">Verified by <?= e($r['admin_name']) ?></div>
                </div>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (count($rentals) == 0): ?>
        <tr><td colspan="8" class="empty">No rentals yet. Create one from “New Rental”.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</section>

<?php require "footer.php"; ?>
