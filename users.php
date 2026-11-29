<?php
require "config.php";

function validate_user($name, $email, $phone, $role, $roles) {
    if ($name === null || mb_strlen($name) > 100) {
        return "Enter a full name (up to 100 characters).";
    }
    if ($email === null || mb_strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Enter a valid email address.";
    }
    if ($phone !== null && !preg_match('/^[0-9+\-]{7,15}$/', $phone)) {
        return "Phone must be 7 to 15 characters (digits, + and - only).";
    }
    if (!in_array($role, $roles, true)) {
        return "Select a valid role.";
    }
    return null;
}

function admin_count($pdo) {
    return (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
}

function current_role($pdo, $id) {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'add' || $action === 'update') {
        $name  = post('full_name');
        $email = post('email');
        $phone = post('phone');
        $role  = post('role');

        $error = validate_user($name, $email, $phone, $role, $ROLES);
        if ($error) {
            go("users.php", $error, "error");
        }

        try {
            if ($action === 'add') {
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, role)
                                       VALUES (:name, :email, :phone, :role)");
                $stmt->execute([':name' => $name, ':email' => $email, ':phone' => $phone, ':role' => $role]);
                go("users.php", "User added successfully.");
            }

            $oldRole = current_role($pdo, $id);
            if ($oldRole === false) {
                go("users.php", "User not found.", "error");
            }
            if ($oldRole === 'admin' && $role !== 'admin' && admin_count($pdo) <= 1) {
                go("users.php", "At least one admin is required. Make another user an admin first.", "error");
            }
            $stmt = $pdo->prepare("UPDATE users
                                   SET full_name = :name, email = :email, phone = :phone, role = :role
                                   WHERE user_id = :id");
            $stmt->execute([':name' => $name, ':email' => $email, ':phone' => $phone, ':role' => $role, ':id' => $id]);
            go("users.php", "User updated successfully.");
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                go("users.php", "This email address is already in use.", "error");
            }
            go("users.php", "Unable to save the user.", "error");
        }
    }

    if ($action === 'delete') {
        $oldRole = current_role($pdo, $id);
        if ($oldRole === false) {
            go("users.php", "User not found.", "error");
        }
        if ($oldRole === 'admin' && admin_count($pdo) <= 1) {
            go("users.php", "The last admin cannot be deleted.", "error");
        }
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = :id");
        $stmt->execute([':id' => $id]);
        go("users.php", "User deleted successfully.");
    }
}

$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
    $stmt->execute([':id' => (int)$_GET['edit']]);
    $editUser = $stmt->fetch() ?: null;
}
$form = $editUser ?: ['user_id' => '', 'full_name' => '', 'email' => '', 'phone' => '', 'role' => 'customer'];

$q          = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? '';

$sql    = "SELECT * FROM users WHERE 1 = 1";
$params = [];
if ($q !== '') {
    $sql .= " AND (full_name LIKE :q1 OR email LIKE :q2 OR phone LIKE :q3)";
    $params[':q1'] = $params[':q2'] = $params[':q3'] = "%$q%";
}
if (in_array($roleFilter, $ROLES, true)) {
    $sql .= " AND role = :role";
    $params[':role'] = $roleFilter;
}
$sql .= " ORDER BY user_id";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$pageTitle = "Users";
$active    = "users";
require "header.php";
?>

<section>
  <div class="page-head">
    <div>
      <h2>Users</h2>
      <p class="note">Add, edit and delete customers and admins. <?= e($totalUsers) ?> user<?= $totalUsers == 1 ? '' : 's' ?> in total.</p>
    </div>
    <span class="tag">Table · users</span>
  </div>

  <details class="add-box" <?= $editUser ? 'open' : '' ?>>
    <summary><?= $editUser ? 'Edit user #' . e($editUser['user_id']) : 'Add user' ?></summary>
    <form method="post" action="users.php" class="form-grid">
      <input type="hidden" name="action" value="<?= $editUser ? 'update' : 'add' ?>">
      <input type="hidden" name="id" value="<?= e($form['user_id']) ?>">
      <label>Full name <input type="text" name="full_name" maxlength="100" value="<?= e($form['full_name']) ?>" required></label>
      <label>Email <input type="email" name="email" maxlength="120" value="<?= e($form['email']) ?>" required></label>
      <label>Phone <input type="text" name="phone" maxlength="15" value="<?= e($form['phone']) ?>" placeholder="01711000001"></label>
      <label>Role
        <select name="role" required>
          <?php foreach ($ROLES as $r): ?>
            <option value="<?= e($r) ?>" <?= $form['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="form-actions-row">
        <button class="btn" type="submit"><?= $editUser ? 'Update user' : 'Save user' ?></button>
        <?php if ($editUser): ?>
          <a class="btn alt" href="users.php">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </details>

  <form method="get" action="users.php" class="inline filter">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email or phone" aria-label="Search users">
    <select name="role" aria-label="Filter by role">
      <option value="">All roles</option>
      <?php foreach ($ROLES as $r): ?>
        <option value="<?= e($r) ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-small" type="submit">Search</button>
    <?php if ($q !== '' || $roleFilter !== ''): ?>
      <a class="btn btn-small alt" href="users.php">Clear</a>
    <?php endif; ?>
  </form>

  <div class="table-box">
    <table>
      <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Joined</th><th>Actions</th></tr>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="id"><?= e($u['user_id']) ?></td>
          <td><strong><?= e($u['full_name']) ?></strong></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['phone'] ?: '—') ?></td>
          <td><span class="badge <?= $u['role'] === 'admin' ? 'olive' : 'sage' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
          <td><?= e(substr($u['created_at'], 0, 10)) ?></td>
          <td>
            <div class="row-actions">
              <a class="btn btn-small alt" href="users.php?edit=<?= e($u['user_id']) ?>">Edit</a>
              <form method="post" action="users.php" onsubmit="return confirm('Delete this user? This cannot be undone.');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= e($u['user_id']) ?>">
                <button class="btn-del" type="submit">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($users) === 0): ?>
        <tr><td colspan="7" class="empty"><?= ($q !== '' || $roleFilter !== '') ? 'No users match your search.' : 'No users yet. Use “Add user” to create one.' ?></td></tr>
      <?php endif; ?>
    </table>
  </div>
</section>

<?php require "footer.php"; ?>
