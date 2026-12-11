<?php
/*
 * index.php - Dashboard (shudhu main tothyo: koyta rental cholche, ke ki nise)
 */
require "config.php";

// 1. Summary card er number (simple COUNT / SUM)
$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM rentals WHERE status = 'Active')                                    AS active_rentals,
        (SELECT COUNT(*) FROM rentals WHERE payment_status = 'Pending' AND status <> 'Cancelled') AS pending_payments,
        (SELECT COUNT(*) FROM overdue_rentals)                                                    AS overdue_count,
        (SELECT COALESCE(SUM(stock), 0) FROM items)                                               AS units_in_stock
")->fetch();

// 2. VIEW (rental_summary): ekhon kon customer kon item niye ache
$current = $pdo->query("
    SELECT rental_id, customer, item_name, quantity, return_date, status, payment_status,
           IF(status = 'Active' AND return_date < CURDATE(), 1, 0) AS is_late
    FROM rental_summary
    WHERE status IN ('Pending', 'Active')
    ORDER BY return_date
")->fetchAll();

// 3. VIEW (rental_summary): ferot asha item gulor details (notun ferot age)
$returned = $pdo->query("
    SELECT rental_id, customer, item_name, quantity, return_date, actual_return_date, total_amount, fine_amount
    FROM rental_summary
    WHERE status = 'Returned'
    ORDER BY actual_return_date DESC, rental_id DESC
")->fetchAll();

function status_class($s) {
    return ['Pending' => 'yellow', 'Active' => 'green', 'Returned' => 'sage', 'Cancelled' => 'red',
            'Unpaid' => 'red', 'Paid' => 'green'][$s] ?? '';
}

$pageTitle = "Dashboard";
$active    = "dashboard";
require "header.php";
?>

<section>
  <div class="page-head">
    <div>
      <h2>Dashboard</h2>
      <p class="note">Who has rented what right now, and what has been returned.</p>
    </div>
    <span class="tag">VIEW · rental_summary</span>
  </div>

  <div class="stats">
    <div class="stat feature">
      <span class="stat-label">Active rentals</span>
      <span class="stat-value"><?= e($stats['active_rentals']) ?></span>
    </div>
    <div class="stat warn">
      <span class="stat-label">Payments to verify</span>
      <span class="stat-value"><?= e($stats['pending_payments']) ?></span>
    </div>
    <div class="stat alert">
      <span class="stat-label">Overdue rentals</span>
      <span class="stat-value"><?= e($stats['overdue_count']) ?></span>
    </div>
    <div class="stat">
      <span class="stat-label">Units in stock</span>
      <span class="stat-value"><?= e($stats['units_in_stock']) ?></span>
    </div>
  </div>

  <div class="panel panel-wide">
    <div class="panel-head"><h3>Current rentals</h3><span class="tag">Pending + Active</span></div>
    <div class="table-box"><table>
      <tr><th>ID</th><th>Customer</th><th>Item</th><th>Due date</th><th>Status</th><th>Payment</th></tr>
      <?php foreach ($current as $r): ?>
        <tr>
          <td class="id"><?= e($r['rental_id']) ?></td>
          <td><strong><?= e($r['customer']) ?></strong></td>
          <td><?= e($r['item_name']) ?> × <?= e($r['quantity']) ?></td>
          <td><?= e($r['return_date']) ?></td>
          <td>
            <span class="badge <?= status_class($r['status']) ?>"><?= e($r['status']) ?></span>
            <?php if ($r['is_late']): ?><span class="badge red">Late</span><?php endif; ?>
          </td>
          <td><span class="badge <?= status_class($r['payment_status']) ?>"><?= e($r['payment_status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($current) == 0): ?>
        <tr><td colspan="6" class="empty">No pending or active rentals right now.</td></tr>
      <?php endif; ?>
    </table></div>
  </div>

  <div class="panel panel-wide">
    <div class="panel-head"><h3>Returned items</h3><span class="tag">Status · Returned</span></div>
    <div class="table-box"><table>
      <tr><th>ID</th><th>Customer</th><th>Item</th><th>Due date</th><th>Returned on</th><th>Total</th><th>Late fine</th></tr>
      <?php foreach ($returned as $r): ?>
        <tr>
          <td class="id"><?= e($r['rental_id']) ?></td>
          <td><strong><?= e($r['customer']) ?></strong></td>
          <td><?= e($r['item_name']) ?> × <?= e($r['quantity']) ?></td>
          <td><?= e($r['return_date']) ?></td>
          <td><?= e($r['actual_return_date']) ?></td>
          <td class="money">৳ <?= taka($r['total_amount']) ?></td>
          <td class="money">
            <?php if ($r['fine_amount'] > 0): ?>
              <span class="badge red">৳ <?= taka($r['fine_amount']) ?></span>
            <?php else: ?>
              <span class="badge green">On time</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($returned) == 0): ?>
        <tr><td colspan="7" class="empty">No items have been returned yet.</td></tr>
      <?php endif; ?>
    </table></div>
  </div>
</section>

<?php require "footer.php"; ?>
