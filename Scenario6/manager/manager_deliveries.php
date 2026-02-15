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

/* =========================
   ASSIGN RIDER
========================= */
if (isset($_POST['assign'])) {
    $order_id = (int)$_POST['order_id'];
    $rider_id = (int)$_POST['rider_id'];

    $conn->prepare("
        INSERT INTO deliveries (order_id, rider_id, status)
        VALUES (?, ?, 'Assigned')
        ON DUPLICATE KEY UPDATE 
            rider_id = VALUES(rider_id),
            status = 'Assigned'
    ")->execute([$order_id, $rider_id]);

    header("Location: deliveries.php");
    exit;
}

/* =========================
   DETERMINE VIEW
========================= */
$view = $_GET['view'] ?? 'active';
if (!in_array($view, ['active', 'completed'])) {
    $view = 'active';
}

/* =========================
   FETCH DELIVERIES
========================= */
if ($view === 'active') {
    $deliveries = $conn->query("
        SELECT 
            o.id AS order_id,
            o.total,
            u.username AS customer_name,
            d.id AS delivery_id,
            d.status,
            r.username AS rider_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN deliveries d ON o.id = d.order_id
        LEFT JOIN users r ON d.rider_id = r.id
        WHERE o.order_type='Delivery'
          AND (d.status IS NULL OR d.status != 'Delivered')
        ORDER BY o.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $deliveries = $conn->query("
        SELECT 
            o.id AS order_id,
            o.total,
            u.username AS customer_name,
            d.id AS delivery_id,
            d.status,
            r.username AS rider_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN deliveries d ON o.id = d.order_id
        LEFT JOIN users r ON d.rider_id = r.id
        WHERE d.status = 'Delivered'
        ORDER BY o.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/* =========================
   FETCH RIDERS
========================= */
$riders = $conn->query("
    SELECT id, username 
    FROM users 
    WHERE role_id = 5
      AND status = 'Active'
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   TEMPLATE VARS
========================= */
$title = "Deliveries";
$activePage = "deliveries";

ob_start();
?>

<style>
body {
    background: #f8f9fa;
}

h3 {
    color: #198754;
}

/* Table */
.table thead {
    background-color: #198754;
    color: #fff;
}

.table-hover tbody tr:hover {
    background-color: rgba(25,135,84,0.15);
}

/* Badges */
.badge {
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 50px;
}

/* Buttons */
.btn-primary {
    background-color: #198754;
    border: none;
}

.btn-primary:hover {
    background-color: #146c43;
}

.btn-outline-primary {
    border-color: #198754;
    color: #198754;
}

.btn-outline-primary:hover {
    background-color: #198754;
    color: #fff;
}

.btn-success {
    background-color: #111;
    border: none;
}

.btn-success:hover {
    background-color: #222;
}

/* Card */
.card {
    border-radius: 12px;
}

.select-rider {
    max-width: 180px;
}
</style>

<h3 class="fw-bold mb-3">🚚 Delivery Management</h3>

<div class="mb-3">
    <a href="?view=active"
       class="btn btn-sm <?= $view=='active' ? 'btn-primary' : 'btn-outline-primary' ?>">
       Active Deliveries
    </a>

    <a href="?view=completed"
       class="btn btn-sm <?= $view=='completed' ? 'btn-success' : 'btn-outline-success' ?>">
       Completed Deliveries
    </a>
</div>

<div class="card shadow-sm">
<div class="card-body p-0">

<table class="table table-hover align-middle mb-0">
<thead>
<tr>
    <th>Order</th>
    <th>Customer</th>
    <th>Rider</th>
    <th>Status</th>
    <th class="text-end">Action</th>
</tr>
</thead>
<tbody>

<?php if (empty($deliveries)): ?>
<tr>
    <td colspan="5" class="text-center text-muted py-4">
        No delivery orders
    </td>
</tr>
<?php endif; ?>

<?php foreach ($deliveries as $d): ?>
<tr>
    <td>#<?= $d['order_id'] ?></td>
    <td><?= htmlspecialchars($d['customer_name']) ?></td>
    <td><?= htmlspecialchars($d['rider_name'] ?? '-') ?></td>

    <td>
        <span class="badge 
        <?= $d['status']=='Assigned' ? 'bg-warning text-dark' :
           ($d['status']=='Out for Delivery' ? 'bg-danger' :
           ($d['status']=='Delivered' ? 'bg-success' : 'bg-secondary')) ?>">
        <?= $d['status'] ?? 'Pending' ?>
        </span>
    </td>

    <td class="text-end">
        <?php if ($view === 'active' && !$d['delivery_id']): ?>
            <form method="POST" class="d-flex gap-2 justify-content-end">
                <input type="hidden" name="order_id" value="<?= $d['order_id'] ?>">
                <select name="rider_id"
                        class="form-select form-select-sm select-rider"
                        required>
                    <option value="">Select Rider</option>
                    <?php foreach ($riders as $r): ?>
                        <option value="<?= $r['id'] ?>">
                            <?= htmlspecialchars($r['username']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button name="assign" class="btn btn-sm btn-primary">
                    Assign
                </button>
            </form>
        <?php elseif ($view === 'active'): ?>
            <span class="text-muted">In progress</span>
        <?php else: ?>
            <span class="text-success fw-bold">Completed</span>
        <?php endif; ?>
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
