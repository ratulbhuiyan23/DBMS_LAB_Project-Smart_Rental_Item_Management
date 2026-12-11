<?php
/*
 * users.php - Manage customers and admins.
 * Role changes are allowed; users with rental history cannot be deleted.
 */
require "config.php";

// ---------- 1. ADD ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (full_name, email, phone, role)
            VALUES (:name, :email, :phone, :role)
        ");
        $stmt->execute([
            ':name'  => post('full_name'),
            ':email' => post('email'),
            ':phone' => post('phone'),
            ':role'  => post('role'),
        ]);
        go("users.php", "User added successfully.");
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) == 1062) {
            go("users.php", "This email address is already in use.", "error");
        }
        go("users.php", "Unable to add user. " . $e->getMessage(), "error");
    }
}

// ---------- 2. CHANGE ROLE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_role') {
    $id = (int)($_POST['id'] ?? 0);
    $newRole = $_POST['role'] ?? '';

    if (!in_array($newRole, $ROLES, true)) {
        go("users.php", "Please select a valid role.", "error");
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE user_id = :id");
        $stmt->execute([':role' => $newRole, ':id' => $id]);

        if ($stmt->rowCount() === 0) {
            go("users.php", "No role change was made.", "error");
        }
        go("users.php", "User role updated successfully.");
    } catch (PDOException $e) {
        go("users.php", "Unable to update user role.", "error");
    }
}

// ---------- 3. DELETE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);

    try {
        // A user may be referenced as a customer or as the admin who verified payment.
        $check = $pdo->prepare("
            SELECT
                (SELECT COUNT(*) FROM rentals WHERE user_id = :customer_id) +
                (SELECT COUNT(*) FROM rentals WHERE verified_by = :admin_id) AS rental_refs
        ");
        $check->execute([
            ':customer_id' => $id,
            ':admin_id' => $id,
        ]);
        $refs = (int)$check->fetchColumn();

        if ($refs > 0) {
            go("users.php", "This user cannot be deleted because the user is linked to rental history. You can keep the account or change its role if it has no rental records.", "error");
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = :id");
        $stmt->execute([':id' => $id]);
        go("users.php", "User deleted successfully.");
    } catch (PDOException $e) {
        go("users.php", "Unable to delete user.", "error");
    }
}

// ---------- 4. LIST ----------
$users = $pdo->query("
    SELECT
        u.*,
        (
            SELECT COUNT(*) FROM rentals r
            WHERE r.user_id = u.user_id OR r.verified_by = u.user_id
        ) AS rental_refs
    FROM users u
    ORDER BY u.user_id
")->fetchAll();

$pageTitle = "Users";
$active    = "users";
require "header.php";
?>

<section>
  <div class="page-head">
    <div>
      <h2>Users</h2>
      <p class="note">Manage customers and admins. Users linked to rental history are protected from deletion.</p>
    </div>
    <span class="tag">Table · users</span>
  </div>

  <details class="add-box">
    <summary>Add user</summary>
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="add">
      <label>Full name <input type="text" name="full_name" required></label>
      <label>Email <input type="email" name="email" required></label>
      <label>Phone <input type="text" name="phone"></label>
      <label>Role
        <select name="role" required>
          <?php foreach ($ROLES as $r): ?>
            <option value="<?= e($r) ?>"><?= e(ucfirst($r)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn" type="submit">Save user</button>
    </form>
  </details>

  <div class="table-box">
    <table>
      <tr>
        <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Actions</th>
      </tr>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="id"><?= e($u['user_id']) ?></td>
          <td><strong><?= e($u['full_name']) ?></strong></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['phone'] ?: '—') ?></td>
          <td>
            <span class="badge <?= $u['role'] === 'admin' ? 'olive' : 'sage' ?>"><?= e(ucfirst($u['role'])) ?></span>
          </td>
          <td>
            <div class="row-actions">
              <form method="post" class="inline">
                <input type="hidden" name="action" value="change_role">
                <input type="hidden" name="id" value="<?= e($u['user_id']) ?>">
                <select name="role" aria-label="Change role for <?= e($u['full_name']) ?>">
                  <?php foreach ($ROLES as $r): ?>
                    <option value="<?= e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>>
                      <?= e(ucfirst($r)) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-small alt" type="submit">Update role</button>
              </form>
              <?php if ((int)$u['rental_refs'] === 0): ?>
                <form method="post" onsubmit="return confirm('Delete this user? This action cannot be undone.');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= e($u['user_id']) ?>">
                  <button class="btn-del" type="submit">Delete</button>
                </form>
              <?php else: ?>
                <span class="note">Protected by rental history</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($users) === 0): ?>
        <tr><td colspan="6" class="empty">No users found. Use “Add user” to create one.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</section>

<?php require "footer.php"; ?>
