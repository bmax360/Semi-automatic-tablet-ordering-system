<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

/* =====================
   FETCH ROLES
===================== */
$roles = $conn->query("
    SELECT * FROM roles ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* =====================
   FETCH USERS GROUPED BY ROLE
===================== */
$stmt = $conn->prepare("
    SELECT users.*, roles.name AS role_name
    FROM users
    JOIN roles ON users.role_id = roles.id
    WHERE users.email != 'admin@gmail.com'
    ORDER BY roles.id, users.username
");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$usersByRole = [];
foreach ($users as $u) {
    $usersByRole[$u['role_id']][] = $u;
}

/* =====================
   PAGE VARS
===================== */
$title = "Roles Overview";
$activePage = "roles";

ob_start();
?>

<style>
body {
  background: #f4f4f4;
}

/* Page Header */
.page-header {
  background: linear-gradient(135deg, #000, #b00000);
  color: #fff;
  padding: 20px 25px;
  border-radius: 14px;
}

/* Role Card */
.role-card {
  border-radius: 16px;
  overflow: hidden;
  transition: transform 0.2s ease;
}

.role-card:hover {
  transform: translateY(-4px);
}

.role-header {
  background: #000;
  color: #fff;
  padding: 14px 18px;
  font-weight: 700;
  border-left: 6px solid #b00000;
}

/* User list */
.list-group-item {
  border: none;
  padding: 14px 0;
  border-bottom: 1px solid #eee;
}

.list-group-item:last-child {
  border-bottom: none;
}

.user-name {
  font-weight: 600;
}

.badge {
  font-weight: 600;
  padding: 6px 12px;
  border-radius: 50px;
}
</style>

<!-- PAGE HEADER -->
<div class="page-header mb-4">
  <h4 class="fw-bold mb-1">Roles Overview</h4>
  <p class="mb-0 small opacity-75">View users assigned to each role</p>
</div>

<!-- USERS PER ROLE -->
<div class="row g-4">

<?php foreach ($roles as $r): ?>
  <div class="col-lg-4 col-md-6">

    <div class="card role-card shadow-sm h-100">
      <div class="role-header">
        <?= htmlspecialchars($r['name']) ?>
      </div>

      <div class="card-body">

        <?php if (!isset($usersByRole[$r['id']])): ?>
          <p class="text-muted mb-0">No users assigned</p>
        <?php else: ?>

          <ul class="list-group list-group-flush">
            <?php foreach ($usersByRole[$r['id']] as $u): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">

                <div>
                  <div class="user-name"><?= htmlspecialchars($u['username']) ?></div>
                  <small class="text-muted"><?= htmlspecialchars($u['email']) ?></small>
                </div>

                <?php
                  $badge = match($u['status']) {
                    'Active' => 'bg-success',
                    'Pending' => 'bg-warning text-dark',
                    default => 'bg-secondary'
                  };
                ?>
                <span class="badge <?= $badge ?>">
                  <?= $u['status'] ?>
                </span>

              </li>
            <?php endforeach; ?>
          </ul>

        <?php endif; ?>

      </div>
    </div>

  </div>
<?php endforeach; ?>

</div>

<?php
$content = ob_get_clean();
require 'layout.php';
