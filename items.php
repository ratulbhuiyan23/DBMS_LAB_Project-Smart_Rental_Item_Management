<?php
/*
 * items.php - Items table er page (ADD, TOGGLE availability, DELETE, LIST)
 * category ekhon items table er ekta column (alada table nai).
 */
require "config.php";

// ---------- 1. ADD ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    try {
        $sql = "INSERT INTO items (item_name, category, daily_rent, stock, availability)
                VALUES (:item_name, :category, :daily_rent, :stock, :availability)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':item_name'   => post('item_name'),
            ':category'    => post('category'),
            ':daily_rent'  => post('daily_rent'),
            ':stock'       => post('stock'),
            ':availability'=> post('availability'),
        ]);
        go("items.php", "Item added successfully.");
    } catch (PDOException $e) {
        go("items.php", "Unable to add item. " . $e->getMessage(), "error");
    }
}

// ---------- 2. UPDATE: Available <-> Unavailable ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    try {
        $stmt = $pdo->prepare("UPDATE items
            SET availability = IF(availability = 'Available', 'Unavailable', 'Available')
            WHERE item_id = :id");
        $stmt->execute([':id' => $_POST['id']]);
        go("items.php", "Item availability updated.");
    } catch (PDOException $e) {
        go("items.php", "Unable to update availability.", "error");
    }
}

// ---------- 3. DELETE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        $stmt = $pdo->prepare("DELETE FROM items WHERE item_id = :id");
        $stmt->execute([':id' => $_POST['id']]);
        go("items.php", "Item deleted successfully.");
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) == 1451) {
            go("items.php", "This item cannot be deleted because it is used in rental history.", "error");
        }
        go("items.php", "Unable to delete item.", "error");
    }
}

// ---------- 4. LIST ----------
$items = $pdo->query("SELECT * FROM items ORDER BY item_id")->fetchAll();

$pageTitle = "Items";
$active    = "items";
require "header.php";
?>

<section>
  <div class="page-head">
    <div>
      <h2>Items</h2>
      <p class="note">Manage rental items, daily rent, stock and availability.</p>
    </div>
    <span class="tag">Table · items</span>
  </div>

  <details class="add-box">
    <summary>Add item</summary>
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="add">
      <label>Item name <input type="text" name="item_name" placeholder="e.g. DSLR Camera" required></label>
      <label>Category <input type="text" name="category" placeholder="Electronics, Camping..." required></label>
      <label>Daily rent (৳) <input type="number" name="daily_rent" min="0.01" step="0.01" required></label>
      <label>Stock (units available) <input type="number" name="stock" min="0" value="1" required></label>
      <label>Availability
        <select name="availability" required>
          <?php foreach ($AVAILABILITY as $a): ?>
            <option><?= e($a) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn" type="submit">Save item</button>
    </form>
  </details>

  <div class="table-box">
    <table>
      <tr><th>ID</th><th>Item</th><th>Category</th><th>Daily rent</th><th>Stock</th><th>Availability</th><th>Actions</th></tr>
      <?php foreach ($items as $i): ?>
        <tr>
          <td class="id"><?= e($i['item_id']) ?></td>
          <td><strong><?= e($i['item_name']) ?></strong></td>
          <td><?= e($i['category']) ?></td>
          <td class="money">৳ <?= taka($i['daily_rent']) ?></td>
          <td><?= e($i['stock']) ?></td>
          <td>
            <form method="post" class="inline">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= e($i['item_id']) ?>">
              <span class="badge <?= $i['availability'] == 'Available' ? 'green' : 'red' ?>"><?= e($i['availability']) ?></span>
              <button class="btn btn-small alt" type="submit"><?= $i['availability'] == 'Available' ? 'Mark unavailable' : 'Mark available' ?></button>
            </form>
          </td>
          <td>
            <form method="post" onsubmit="return confirm('Delete this item?');">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= e($i['item_id']) ?>">
              <button class="btn-del" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($items) == 0): ?>
        <tr><td colspan="7" class="empty">No items yet. Use “Add item” to create the first one.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</section>

<?php require "footer.php"; ?>
