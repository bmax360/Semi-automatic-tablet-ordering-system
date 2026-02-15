<?php
require '../auth/auth.php';
require '../config/db.php';

/*
|--------------------------------------------------------------------------
| ROLE CHECK
|--------------------------------------------------------------------------
| Allow ONLY MANAGER (3) and ADMIN (1)
*/
checkRoles([1, 6]);

/* ===========================
   DATA
=========================== */

$activeOrders = $conn->query("
  SELECT COUNT(*) FROM orders
  WHERE status IN ('Pending','Preparing','Ready')
")->fetchColumn();

$todaySales = $conn->query("
  SELECT IFNULL(SUM(total),0)
  FROM orders
  WHERE paid = 1
  AND DATE(paid_at) = CURDATE()
")->fetchColumn();

$deliveries = $conn->query("
  SELECT COUNT(*) FROM deliveries
  WHERE status != 'Delivered'
")->fetchColumn();

$completedOrders = $conn->query("
  SELECT COUNT(*) FROM orders
  WHERE status = 'Completed'
")->fetchColumn();

/* ===========================
   SALES SUMMARY FOR CHARTS
=========================== */

// DAILY revenue last 30 days
$dailyRevenue = $conn->query("
    SELECT DATE(paid_at) AS date, SUM(total) AS revenue
    FROM orders
    WHERE paid = 1
    AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DATE(paid_at)
    ORDER BY DATE(paid_at)
")->fetchAll(PDO::FETCH_ASSOC);

$dailyLabels = [];
$dailyData   = [];
foreach ($dailyRevenue as $d) {
    $dailyLabels[] = date('M d', strtotime($d['date']));
    $dailyData[]   = (float)$d['revenue'];
}

/* ===========================
   PAGE VARIABLES
=========================== */

$title = "Manager Dashboard";
$activePage = "dashboard";

/* ===========================
   CONTENT
=========================== */

ob_start();
?>

<style>
body {
  background: #f4f4f4;
}

.dashboard-title {
  border-left: 6px solid #198754;
  padding-left: 15px;
}

.stat-card {
  border-radius: 14px;
  border: none;
  transition: .25s;
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 10px 25px rgba(0,0,0,.15);
}

.icon-circle {
  width: 52px;
  height: 52px;
  font-size: 1.4rem;
}
</style>

<div class="mb-4 dashboard-title">
  <h2 class="fw-bold mb-0">Manager Overview</h2>
  <p class="text-muted mb-0">Operations & sales monitoring</p>
</div>

<!-- STATS -->
<div class="row g-4 mb-4">

  <div class="col-md-3">
    <div class="card stat-card">
      <div class="card-body d-flex align-items-center">
        <div class="me-3 bg-dark text-white rounded-circle d-flex align-items-center justify-content-center icon-circle">🧾</div>
        <div>
          <small class="text-muted">Active Orders</small>
          <h3 class="fw-bold mb-0"><?= $activeOrders ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="card stat-card">
      <div class="card-body d-flex align-items-center">
        <div class="me-3 bg-success text-white rounded-circle d-flex align-items-center justify-content-center icon-circle">₱</div>
        <div>
          <small class="text-muted">Today's Sales</small>
          <h3 class="fw-bold mb-0">₱<?= number_format($todaySales, 2) ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="card stat-card">
      <div class="card-body d-flex align-items-center">
        <div class="me-3 bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center icon-circle">🚚</div>
        <div>
          <small class="text-muted">Pending Deliveries</small>
          <h3 class="fw-bold mb-0"><?= $deliveries ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="card stat-card">
      <div class="card-body d-flex align-items-center">
        <div class="me-3 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center icon-circle">✅</div>
        <div>
          <small class="text-muted">Completed Orders</small>
          <h3 class="fw-bold mb-0"><?= $completedOrders ?></h3>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- QUICK ACTIONS -->
<div class="card mb-4">
  <div class="card-header bg-dark text-white fw-semibold">
    Manager Actions
  </div>
  <div class="card-body">
    <div class="d-flex gap-2 flex-wrap">
      <a href="orders.php" class="btn btn-outline-dark">View Orders</a>
      <a href="sales.php" class="btn btn-outline-success">Sales Report</a>
      <a href="deliveries.php" class="btn btn-outline-warning">Manage Deliveries</a>
    </div>
  </div>
</div>

<!-- SALES CHART -->
<div class="card shadow-sm">
  <div class="card-body">
    <h6 class="fw-bold mb-3">Daily Revenue (Last 30 Days)</h6>
    <canvas id="dailyChart"></canvas>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($dailyLabels) ?>,
        datasets: [{
            label: 'Revenue (₱)',
            data: <?= json_encode($dailyData) ?>,
            backgroundColor: 'rgba(25,135,84,.6)',
            borderColor: 'rgba(25,135,84,1)',
            borderWidth: 1
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        responsive: true
    }
});
</script>

<?php
$content = ob_get_clean();
require 'manager_layout.php';
