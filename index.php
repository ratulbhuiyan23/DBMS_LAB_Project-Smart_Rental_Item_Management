<?php
require "config.php";

$stats = $pdo->query("
    SELECT
        COUNT(*)                                                    AS total_users,
        COALESCE(SUM(role = 'customer'), 0)                         AS customers,
        COALESCE(SUM(role = 'admin'), 0)                            AS admins,
        COALESCE(SUM(created_at >= CURDATE() - INTERVAL 7 DAY), 0)  AS new_this_week
    FROM users
")->fetch();

$recent = $pdo->query("
    SELECT user_id, full_name, email, role, created_at
    FROM users
    ORDER BY created_at DESC, user_id DESC
    LIMIT 5
")->fetchAll();

$pageTitle = "Dashboard";
$active    = "dashboard";
require "header.php";
?>

<section>
  <div class="page-head">
    <div>
      <h2>Dashboard</h2>
      <p class="note">A quick look at the users in the system.</p>
    </div>
    <span class="tag">Table · users</span>
  </div>

  <div class="stats">
    <div class="stat feature">
      <span class="stat-label">Total users</span>
      <span class="stat-value"><?= e($stats['total_users']) ?></span>
    </div>
    <div class="stat">
      <span class="stat-label">Customers</span>
      <span class="stat-value"><?= e($stats['customers']) ?></span>
    </div>
    <div class="stat">
      <span class="stat-label">Admins</span>
      <span class="stat-value"><?= e($stats['admins']) ?></span>
    </div>
    <div class="stat warn">
      <span class="stat-label">Joined in last 7 days</span>
      <span class="stat-value"><?= e($stats['new_this_week']) ?></span>
    </div>
  </div>

  <div class="panel panel-wide">
    <div class="panel-head">
      <h3>Recently added users</h3>
      <a class="btn btn-small alt" href="users.php">View all users</a>
    </div>
    <div class="table-box"><table>
      <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr>
      <?php foreach ($recent as $u): ?>
        <tr>
          <td class="id"><?= e($u['user_id']) ?></td>
          <td><strong><?= e($u['full_name']) ?></strong></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge <?= $u['role'] === 'admin' ? 'olive' : 'sage' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
          <td><?= e(substr($u['created_at'], 0, 10)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($recent) === 0): ?>
        <tr><td colspan="5" class="empty">No users yet. Add one from the Users page.</td></tr>
      <?php endif; ?>
    </table></div>
  </div>
</section>

<?php require "footer.php"; ?>
