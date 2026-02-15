<?php
require '../auth/auth.php';
require '../config/db.php';

/*
|--------------------------------------------------------------------------
| ROLE CHECK
|--------------------------------------------------------------------------
| Admin (1) & Manager (3)
*/
checkRoles([1,6]);

// =========================
// ORDER FILTER
// =========================
$filter = $_GET['filter'] ?? 'active';
$whereClause = $filter === 'completed'
    ? "WHERE o.status = 'Completed'"
    : "WHERE o.status != 'Completed'";

// =========================
// FETCH ORDERS
// =========================
$orders = $conn->query("
    SELECT 
        o.*,
        u.username,
        t.status AS table_status
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN tables t ON o.table_no = t.table_no
    $whereClause
    ORDER BY o.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// =========================
// FETCH ORDER ITEMS
// =========================
$orderItems = [];
$stmt = $conn->query("
    SELECT 
        oi.order_id,
        oi.quantity,
        oi.price,
        m.name
    FROM order_items oi
    JOIN menu_items m ON oi.menu_id = m.id
");

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $orderItems[$row['order_id']][] = $row;
}

// =========================
// PAGE VARS
// =========================
$title = "Orders Overview";
$activePage = "orders";

ob_start();
?>

<style>
body { background: #f8f8f8; }

.btn-group .btn { font-weight: 600; }

.card { border-radius: 16px; }

.table th, .table td { vertical-align: middle; }
.table thead { background: #198754; color: #fff; }
.table tbody tr:hover { background: rgba(25, 135, 84, 0.1); }

.badge-warning { background: #ffc107; color: #000; }
.badge-primary { background: #0d6efd; color: #fff; }
.badge-success { background: #198754; color: #fff; }
.badge-secondary { background: #6c757d; color: #fff; }
.badge-dark { background: #111; color: #fff; }

ul { margin: 0; padding-left: 20px; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
  <div>
    <h3 class="fw-bold mb-1">Orders Overview</h3>
    <p class="text-muted mb-0">Monitor restaurant order activity</p>
  </div>

  <div class="btn-group mt-2 mt-md-0">
    <a href="manager_orders.php?filter=active"
       class="btn btn-sm <?= $filter === 'active' ? 'btn-success' : 'btn-outline-success' ?>">
       🟢 Active Orders
    </a>

    <a href="manager_orders.php?filter=completed"
       class="btn btn-sm <?= $filter === 'completed' ? 'btn-dark' : 'btn-outline-dark' ?>">
       ✅ Completed Orders
    </a>

    <a href="../waiter/tables.php" class="btn btn-sm btn-outline-secondary ms-2">
       🍽 Table Management
    </a>
  </div>
</div>

<div class="card shadow-sm border-0">
  <div class="card-body p-0 overflow-auto">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>#</th>
          <th>Customer</th>
          <th>Table</th>
          <th>Order Type</th>
          <th>Status</th>
          <th>Total</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if(empty($orders)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-3">No orders found.</td>
          </tr>
        <?php endif; ?>

        <?php foreach ($orders as $o): ?>
        <tr class="align-top">
          <td><?= $o['id'] ?></td>

          <td>
            <?= $o['username'] ? htmlspecialchars($o['username']) : '<em>Guest</em>' ?>
          </td>

          <td>
            <?= $o['table_no'] ?? '—' ?><br>
            <small class="text-muted"><?= $o['table_status'] ?? '' ?></small>
          </td>

          <td>
            <span class="badge bg-info text-dark">
              <?= htmlspecialchars($o['order_type']) ?>
            </span>
          </td>

          <td>
            <?php
              $statusClass = match($o['status']) {
                  'Pending' => 'warning',
                  'Preparing' => 'primary',
                  'Ready' => 'success',
                  'Completed' => 'secondary',
                  default => 'dark'
              };
            ?>
            <span class="badge badge-<?= $statusClass ?>">
              <?= $o['status'] ?>
            </span>
          </td>

          <td>₱<?= number_format($o['total'],2) ?></td>
          <td><?= date('M d, Y h:i A', strtotime($o['created_at'])) ?></td>
        </tr>

        <tr class="table-light">
          <td colspan="7">
            <strong>Items:</strong>
            <ul class="mb-0 ps-3">
              <?php foreach ($orderItems[$o['id']] ?? [] as $i): ?>
                <li>
                  <?= htmlspecialchars($i['name']) ?>
                  x<?= $i['quantity'] ?>
                  (₱<?= number_format($i['price'],2) ?>)
                </li>
              <?php endforeach; ?>
            </ul>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require 'manager_layout.php';
