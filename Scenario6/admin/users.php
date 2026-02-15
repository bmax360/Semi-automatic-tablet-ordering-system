<?php
require '../auth/auth.php';
require '../config/db.php';

// Admin only
checkAdmin();

/* ===========================
   DATA
=========================== */

$stmt = $conn->prepare("
    SELECT users.*, roles.name AS role_name
    FROM users
    JOIN roles ON users.role_id = roles.id
    WHERE users.email != :admin_email
    ORDER BY users.created_at DESC
");
$stmt->execute([
    'admin_email' => 'admin@gmail.com'
]);

$allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$customers = [];
$staff = [];

foreach ($allUsers as $u) {
    if ($u['role_id'] == 7) {
        $customers[] = $u;
    } else {
        $staff[] = $u;
    }
}

$title = "User & Staff Management";
$activePage = "users";

ob_start();
?>

<style>
body {
  background: #f5f5f5;
}

.page-header {
  background: linear-gradient(135deg, #000, #b00000);
  color: #fff;
  padding: 20px 25px;
  border-radius: 12px;
}

.card {
  border-radius: 14px;
}

.table thead {
  background: #000;
  color: #fff;
}

.table tbody tr:hover {
  background-color: #f9f9f9;
}

.badge {
  font-weight: 600;
  letter-spacing: 0.5px;
}

.btn-danger {
  background-color: #b00000;
  border: none;
}

.btn-danger:hover {
  background-color: #900000;
}

.btn-outline-danger:hover,
.btn-outline-warning:hover {
  color: #fff;
}

.section-title {
  border-left: 5px solid #b00000;
  padding-left: 10px;
}
</style>

<!-- PAGE HEADER -->
<div class="page-header d-flex justify-content-between align-items-center mb-4">
  <div>
    <h3 class="fw-bold mb-1">User & Staff Management</h3>
    <p class="mb-0 small opacity-75">Manage system users and staff roles</p>
  </div>
  <a href="add_user.php" class="btn btn-light fw-semibold">
    ➕ Add User
  </a>
</div>

<!-- CUSTOMER USERS -->
<h5 class="fw-bold mt-4 mb-3 section-title">Customer Users</h5>
<div class="card shadow-sm mb-4">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>User</th>
            <th>Email</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>

        <?php if (count($customers) === 0): ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-4">
              No customer users found.
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach ($customers as $u): ?>
          <tr>
            <td class="fw-semibold"><?= $u['id'] ?></td>
            <td class="fw-semibold"><?= htmlspecialchars($u['username']) ?></td>
            <td class="text-muted"><?= htmlspecialchars($u['email']) ?></td>
            <td>
              <?php
                $statusClass = match($u['status']) {
                  'Active' => 'bg-success',
                  'Pending' => 'bg-warning text-dark',
                  default => 'bg-danger'
                };
              ?>
              <span class="badge <?= $statusClass ?> px-3 py-2"><?= $u['status'] ?></span>
            </td>
            <td class="text-end">
              <?php if ($u['status'] === 'Pending'): ?>
                <a href="approve_user.php?id=<?= $u['id'] ?>" class="btn btn-success btn-sm">Approve</a>
                <a href="delete_user.php?id=<?= $u['id'] ?>" class="btn btn-outline-danger btn-sm"
                   onclick="return confirm('Delete this pending user?')">Delete</a>
              <?php else: ?>
                <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                <?php if ($u['status'] !== 'Inactive'): ?>
                  <a href="deactivate_user.php?id=<?= $u['id'] ?>" class="btn btn-outline-danger btn-sm"
                     onclick="return confirm('Deactivate this user?')">Deactivate</a>
                <?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>

        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- STAFF USERS -->
<h5 class="fw-bold mt-4 mb-3 section-title">Staff Users</h5>
<div class="card shadow-sm mb-4">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>User</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>

        <?php if (count($staff) === 0): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">
              No staff users found.
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach ($staff as $u): ?>
          <tr>
            <td class="fw-semibold"><?= $u['id'] ?></td>
            <td class="fw-semibold"><?= htmlspecialchars($u['username']) ?></td>
            <td class="text-muted"><?= htmlspecialchars($u['email']) ?></td>
            <td>
              <span class="badge bg-dark px-3 py-2"><?= htmlspecialchars($u['role_name']) ?></span>
            </td>
            <td>
              <?php
                $statusClass = match($u['status']) {
                  'Active' => 'bg-success',
                  'Pending' => 'bg-warning text-dark',
                  default => 'bg-danger'
                };
              ?>
              <span class="badge <?= $statusClass ?> px-3 py-2"><?= $u['status'] ?></span>
            </td>
            <td class="text-end">
              <?php if ($u['status'] === 'Pending'): ?>
                <a href="approve_user.php?id=<?= $u['id'] ?>" class="btn btn-success btn-sm">Approve</a>
                <a href="delete_user.php?id=<?= $u['id'] ?>" class="btn btn-outline-danger btn-sm"
                   onclick="return confirm('Delete this pending user?')">Delete</a>
              <?php else: ?>
                <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                <?php if ($u['status'] !== 'Inactive'): ?>
                  <a href="deactivate_user.php?id=<?= $u['id'] ?>" class="btn btn-outline-danger btn-sm"
                     onclick="return confirm('Deactivate this user?')">Deactivate</a>
                <?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>

        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require 'layout.php';
