<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

/* =========================
   DATE HANDLING (CORRECT)
========================= */
$today = date('Y-m-d');

$startDate = $_GET['start_date'] ?? $today;
$endDate   = $_GET['end_date'] ?? $today;

$startDateTime = $startDate . ' 00:00:00';
$endDateTime   = $endDate   . ' 23:59:59';

/* =========================
   SALES LOGS (FIXED FILTER)
========================= */
$stmt = $conn->prepare("
    SELECT 
        sl.id,
        sl.order_id,
        o.order_type,
        CASE
            WHEN o.order_type IN ('Dine-in','Takeout') THEN 'Guest'
            WHEN u.username IS NULL THEN 'Guest'
            ELSE u.username
        END AS customer_name,
        sl.amount,
        sl.payment_method,
        sl.created_at
    FROM sales_logs sl
    JOIN orders o ON sl.order_id = o.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE sl.created_at BETWEEN ? AND ?
    ORDER BY sl.created_at DESC
");
$stmt->execute([$startDateTime, $endDateTime]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   TOTAL REVENUE (MATCHING)
========================= */
$stmt = $conn->prepare("
    SELECT SUM(total) AS total_revenue
    FROM orders
    WHERE paid = 1
      AND paid_at BETWEEN ? AND ?
");
$stmt->execute([$startDateTime, $endDateTime]);
$totalRevenue = $stmt->fetchColumn() ?: 0;

/* =========================
   SALES SUMMARY (ALL TIME)
========================= */
$summary = [
    'daily' => $conn->query("
        SELECT DATE(paid_at) AS date, SUM(total) AS revenue
        FROM orders
        WHERE paid = 1
        GROUP BY DATE(paid_at)
        ORDER BY DATE(paid_at) DESC
    ")->fetchAll(PDO::FETCH_ASSOC),

    'weekly' => $conn->query("
        SELECT YEAR(paid_at) AS year, WEEK(paid_at,1) AS week, SUM(total) AS revenue
        FROM orders
        WHERE paid = 1
        GROUP BY YEAR(paid_at), WEEK(paid_at,1)
        ORDER BY YEAR(paid_at) DESC, WEEK(paid_at,1) DESC
    ")->fetchAll(PDO::FETCH_ASSOC),

    'monthly' => $conn->query("
        SELECT YEAR(paid_at) AS year, MONTH(paid_at) AS month, SUM(total) AS revenue
        FROM orders
        WHERE paid = 1
        GROUP BY YEAR(paid_at), MONTH(paid_at)
        ORDER BY YEAR(paid_at) DESC, MONTH(paid_at) DESC
    ")->fetchAll(PDO::FETCH_ASSOC)
];

/* =========================
   PAGE VARS
========================= */
$title = "Sales Logs & Reporting";
$activePage = "sales";
ob_start();
?>

<style>
body {
    background: #f5f5f5;
}

/* Header */
.page-header {
    background: #000;
    color: #fff;
    padding: 20px 25px;
    border-radius: 12px;
    margin-bottom: 20px;
    border-left: 6px solid #b00000;
}

/* Cards */
.card {
    border-radius: 14px;
    overflow: hidden;
    transition: transform .2s ease, box-shadow .2s ease;
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

/* Table */
.table-hover tbody tr:hover {
    background-color: #ffe5e5;
}

.table thead {
    background-color: #b00000;
    color: #fff;
}

.table td, .table th {
    vertical-align: middle;
}

/* Buttons */
.btn-danger {
    background-color: #b00000;
    border: none;
}

.btn-danger:hover {
    background-color: #800000;
}

.btn-outline-secondary {
    border-color: #b00000;
    color: #b00000;
}

.btn-outline-secondary:hover {
    background-color: #b00000;
    color: #fff;
}

/* Revenue summary */
.revenue-card h6 {
    font-weight: 600;
    color: #555;
}

.revenue-card h4 {
    font-weight: 700;
}
</style>

<!-- HEADER -->
<div class="page-header">
    <h3 class="fw-bold mb-1">Sales Logs & Reports</h3>
    <p class="mb-0 opacity-75">Daily, weekly, monthly & filtered sales</p>
</div>

<!-- DATE FILTER -->
<form class="row g-2 mb-4 align-items-end" method="GET">
    <div class="col-md-3">
        <label class="form-label fw-semibold">Start Date</label>
        <input type="date" name="start_date" class="form-control" value="<?= $startDate ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">End Date</label>
        <input type="date" name="end_date" class="form-control" value="<?= $endDate ?>">
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-danger w-100">Filter</button>
    </div>
    <div class="col-md-4 text-end">
        <a href="sales.php" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<!-- TOTAL -->
<div class="alert alert-danger fw-bold">
    Total Revenue: ₱<?= number_format($totalRevenue, 2) ?>
</div>

<!-- SALES TABLE -->
<div class="card shadow-sm mb-4">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Order Type</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($sales)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        No sales found
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach($sales as $s): ?>
                    <tr>
                        <td><?= $s['id'] ?></td>
                        <td>#<?= $s['order_id'] ?></td>
                        <td><?= htmlspecialchars($s['customer_name']) ?></td>
                        <td>
                            <?php
                                $badge = match($s['order_type']) {
                                    'Dine-in'  => 'danger',
                                    'Takeout'  => 'dark',
                                    'Delivery' => 'success',
                                    default    => 'secondary'
                                };
                            ?>
                            <span class="badge bg-<?= $badge ?>">
                                <?= htmlspecialchars($s['order_type']) ?>
                            </span>
                        </td>
                        <td>₱<?= number_format($s['amount'],2) ?></td>
                        <td><?= htmlspecialchars($s['payment_method']) ?></td>
                        <td><?= date('M d, Y h:i A', strtotime($s['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- SUMMARY TOTALS -->
<div class="row g-3 mt-4">

    <div class="col-md-4">
        <div class="card revenue-card border-0 shadow-sm text-center py-3">
            <h6>Daily Revenue</h6>
            <h4 class="text-danger">₱<?= number_format($summary['daily'][0]['revenue'] ?? 0, 2) ?></h4>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card revenue-card border-0 shadow-sm text-center py-3">
            <h6>Weekly Revenue</h6>
            <h4 class="text-dark">₱<?= number_format($summary['weekly'][0]['revenue'] ?? 0, 2) ?></h4>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card revenue-card border-0 shadow-sm text-center py-3">
            <h6>Monthly Revenue</h6>
            <h4 class="text-danger">₱<?= number_format($summary['monthly'][0]['revenue'] ?? 0, 2) ?></h4>
        </div>
    </div>

</div>


<?php
$content = ob_get_clean();
require 'layout.php';
