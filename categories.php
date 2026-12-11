<?php
/*
 * categories.php - Categories table er page (ADD, DELETE, LIST)
 */
require "config.php";

// ---------- 1. ADD ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    try {
        $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (:name)");
        $stmt->execute([':name' => post('category_name')]);
        go("categories.php", "Category add hoyeche.");
    } catch (PDOException $e) {
        go("categories.php", "Add kora gelo na: " . $e->getMessage(), "error");
    }
}

// ---------- 2. DELETE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = :id");
        $stmt->execute([':id' => $_POST['id']]);
        go("categories.php", "Category delete hoyeche.");
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) == 1451) {
            go("categories.php", "Eta delete kora jabe na, karon items table e eta use hocche.", "error");
        }
        go("categories.php", "Delete kora gelo na.", "error");
    }
}

// ---------- 3. LIST ----------
// LEFT JOIN + COUNT: protita category te koyta item ache
$categories = $pdo->query("
    SELECT c.*, COUNT(i.item_id) AS item_count
    FROM categories c
    LEFT JOIN items i ON i.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY c.category_id
")->fetchAll();

$pageTitle = "Categories";
$active    = "categories";
require "header.php";
?>

<section>
  <h2>Categories</h2>
  <p class="note">Table: categories</p>

  <details class="add-box">
    <summary>+ Add category</summary>
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="add">
      <label>Category name <input type="text" name="category_name" required></label>
      <button class="btn" type="submit">Save category</button>
    </form>
  </details>

  <div class="table-box">
    <table>
      <tr><th>ID</th><th>Category</th><th>Items</th><th></th></tr>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td><?= e($c['category_id']) ?></td>
          <td><?= e($c['category_name']) ?></td>
          <td><?= e($c['item_count']) ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Delete this category?');">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= e($c['category_id']) ?>">
              <button class="btn-del" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($categories) == 0): ?>
        <tr><td colspan="4" class="empty">No categories yet.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</section>

<?php require "footer.php"; ?>
