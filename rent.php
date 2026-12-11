<?php
/*
 * rent.php - Notun rental request toiri
 * ----------------------------------------------------------
 * Ekta form theke rentals table e 1 ta row jay (1 customer + 1 item + quantity).
 * Total = daily_rent x quantity x rental din
 * daily_rent database theke ana hoy (browser er price bishshash kora hoy na).
 * TRANSACTION: rental save ar item er stock komano ek shathe hoy,
 * kono ekta fail korle duitai bad (rollback).
 * ----------------------------------------------------------
 */
require "config.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    try {
        $userId = (int)($_POST['user_id'] ?? 0);
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty    = (int)($_POST['quantity'] ?? 0);
        $start  = new DateTime($_POST['rental_date'] ?? '');
        $end    = new DateTime($_POST['return_date'] ?? '');

        if ($qty < 1) {
            throw new Exception("Quantity must be at least 1.");
        }
        if ($end < $start) {
            throw new Exception("The return date cannot be earlier than the rental date.");
        }
        $days = $start->diff($end)->days;
        if ($days < 1) $days = 1;               // minimum 1 din

        $pdo->beginTransaction();

        // customer kina check
        $check = $pdo->prepare("SELECT role FROM users WHERE user_id = :id");
        $check->execute([':id' => $userId]);
        $role = $check->fetchColumn();
        if ($role !== 'customer') {
            throw new Exception("Only customers can rent items.");
        }

        // item er price + stock database theke ane (FOR UPDATE: onno keu ek shathe change korte parbe na)
        $stmt = $pdo->prepare("SELECT daily_rent, stock, availability FROM items WHERE item_id = :id FOR UPDATE");
        $stmt->execute([':id' => $itemId]);
        $item = $stmt->fetch();
        if (!$item || $item['availability'] !== 'Available') {
            throw new Exception("This item is not available.");
        }
        if ($item['stock'] < $qty) {
            throw new Exception("Only " . $item['stock'] . " unit(s) left in stock.");
        }

        $total = $item['daily_rent'] * $qty * $days;

        // 1) rentals e row (status = Pending, payment_status = Unpaid default)
        $stmt = $pdo->prepare("INSERT INTO rentals (user_id, item_id, quantity, rental_date, return_date, total_amount)
                               VALUES (:u, :i, :q, :s, :e, :t)");
        $stmt->execute([
            ':u' => $userId,
            ':i' => $itemId,
            ':q' => $qty,
            ':s' => $start->format('Y-m-d'),
            ':e' => $end->format('Y-m-d'),
            ':t' => $total,
        ]);

        // 2) stock komano. Stock 0 hoye gele availability o Unavailable hoye jay
        $stmt = $pdo->prepare("UPDATE items
                               SET stock = stock - :q,
                                   availability = IF(stock > 0, availability, 'Unavailable')
                               WHERE item_id = :i");
        $stmt->execute([':q' => $qty, ':i' => $itemId]);

        $pdo->commit();
        go("rentals.php", "Rental request saved. Total: ৳ " . taka($total) . " for $days day" . ($days > 1 ? "s" : "") . ".");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        go("rent.php", "Could not save the request: " . $e->getMessage(), "error");
    }
}

$users = $pdo->query("SELECT user_id, full_name FROM users WHERE role = 'customer' ORDER BY full_name")->fetchAll();
$items = $pdo->query("SELECT item_id, item_name, daily_rent, stock FROM items WHERE availability = 'Available' AND stock > 0 ORDER BY item_name")->fetchAll();

$pageTitle = "New Rental";
$active    = "rent";
require "header.php";
?>

<section>
  <div class="page-head">
    <div>
      <h2>New Rental</h2>
      <p class="note">Create a rental request for one customer and one item.</p>
    </div>
    <span class="tag">Table · rentals</span>
  </div>

  <form method="post" class="rent-form">
    <input type="hidden" name="action" value="add">
    <div class="form-grid">
      <label>Customer
        <select name="user_id" required>
          <?php if (count($users) == 0): ?>
            <option value="" disabled selected>No customers yet</option>
          <?php endif; ?>
          <?php foreach ($users as $u): ?>
            <option value="<?= e($u['user_id']) ?>"><?= e($u['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Item
        <select name="item_id" required>
          <?php if (count($items) == 0): ?>
            <option value="" disabled selected>No items in stock</option>
          <?php endif; ?>
          <?php foreach ($items as $i): ?>
            <option value="<?= e($i['item_id']) ?>"><?= e($i['item_name']) ?> (৳ <?= taka($i['daily_rent']) ?>/day, stock: <?= e($i['stock']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Quantity <input type="number" name="quantity" min="1" value="1" required></label>
      <label>Rental date <input type="date" name="rental_date" value="<?= date('Y-m-d') ?>" required></label>
      <label>Return date <input type="date" name="return_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></label>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">Submit request</button>
      <p class="note">Total = daily rent × quantity × days. Item stock is reduced when the rental is saved.</p>
    </div>
  </form>
</section>

<?php require "footer.php"; ?>
