<?php
require '../auth/auth.php';
require '../config/db.php';

checkRoles([1,3]);

/* ===========================
   DATA
=========================== */

$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();

$activeOrders = $conn->query("
  SELECT COUNT(*) FROM orders
  WHERE status IN ('Pending','Preparing','Ready')
")->fetchColumn();

$todaySales = $conn->query("
  SELECT IFNULL(SUM(amount),0)
  FROM sales_logs
  WHERE DATE(created_at) = CURDATE()
")->fetchColumn();

$deliveries = $conn->query("
  SELECT COUNT(*) FROM deliveries
  WHERE status != 'Delivered'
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
    ORDER BY DATE(paid_at) ASC
")->fetchAll(PDO::FETCH_ASSOC);

$dailyLabels = [];
$dailyData   = [];
foreach ($dailyRevenue as $d) {
    $dailyLabels[] = date('M d', strtotime($d['date']));
    $dailyData[]   = (float)$d['revenue'];
}

// WEEKLY revenue last 12 weeks
$weeklyRevenue = $conn->query("
    SELECT YEAR(paid_at) AS year, WEEK(paid_at,1) AS week, SUM(total) AS revenue
    FROM orders
    WHERE paid = 1
    AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK)
    GROUP BY YEAR(paid_at), WEEK(paid_at,1)
    ORDER BY YEAR(paid_at), WEEK(paid_at,1)
")->fetchAll(PDO::FETCH_ASSOC);

$weeklyLabels = [];
$weeklyData   = [];
foreach ($weeklyRevenue as $w) {
    $weeklyLabels[] = "W{$w['week']}-{$w['year']}";
    $weeklyData[]   = (float)$w['revenue'];
}

// MONTHLY revenue last 12 months
$monthlyRevenue = $conn->query("
    SELECT YEAR(paid_at) AS year, MONTH(paid_at) AS month, SUM(total) AS revenue
    FROM orders
    WHERE paid = 1
    AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY YEAR(paid_at), MONTH(paid_at)
    ORDER BY YEAR(paid_at), MONTH(paid_at)
")->fetchAll(PDO::FETCH_ASSOC);

$monthlyLabels = [];
$monthlyData   = [];
foreach ($monthlyRevenue as $m) {
    $monthlyLabels[] = "{$m['year']}-" . str_pad($m['month'],2,'0',STR_PAD_LEFT);
    $monthlyData[]   = (float)$m['revenue'];
}

/* ===========================
   MENU LIST (DASHBOARD)
=========================== */

$menuList = $conn->query("
    SELECT id, name, price, category, image
    FROM menu_items
    WHERE status = 'Available'
    ORDER BY id DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);



/* ===========================
   PAGE VARIABLES (JINJA STYLE)
=========================== */

$title = "Admin Dashboard";
$activePage = "dashboard";

/* ===========================
   CONTENT BLOCK
=========================== */

ob_start(); // start content block
?>

<!-- DASHBOARD HEADER -->
<style>
body {
  background: #f4f4f4;
}

.dashboard-title {
  border-left: 6px solid #dc3545;
  padding-left: 15px;
}

.stat-card {
  border: none;
  border-radius: 14px;
  transition: all .25s ease;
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

.bg-black {
  background: #111 !important;
}

.chart-card {
  border-radius: 16px;
  border: none;
}

.chart-card h6 {
  border-left: 4px solid #dc3545;
  padding-left: 10px;
}

/* MENU CARD */
.menu-card {
    border-radius: 16px;
    transition: transform .25s ease, box-shadow .25s ease;
    overflow: hidden;
}

.menu-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 18px 40px rgba(0,0,0,0.15);
}

/* IMAGE */
.menu-img-wrapper {
    height: 170px;
    overflow: hidden;
}

.menu-img-wrapper img {
    height: 100%;
    object-fit: cover;
}

.no-img {
    height: 170px;
    background: #f1f1f1;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #888;
}

/* CATEGORY BADGE */
.category-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    background: rgba(0,0,0,.75);
    color: #fff;
    padding: 6px 10px;
    font-size: 0.75rem;
    border-radius: 20px;
}

/* PRICE */
.price {
    font-weight: 800;
    color: #dc3545;
    font-size: 1.1rem;
}


</style>

<div class="mb-4 dashboard-title">
  <h2 class="fw-bold mb-0 text-dark">Dashboard Overview</h2>
  <p class="text-muted mb-0">System summary for today</p>
</div>

<!-- DASHBOARD STATS -->
<div class="row g-4 mb-4">

  <!-- USERS -->
  <div class="col-md-3 col-sm-6">
    <div class="card stat-card bg-white">
      <div class="card-body d-flex align-items-center">
        <div class="me-3 rounded-circle bg-danger text-white d-flex align-items-center justify-content-center icon-circle">
          👥
        </div>
        <div>
          <h6 class="text-muted mb-1">Total Users</h6>
          <h3 class="mb-0 fw-bold"><?= $totalUsers ?></h3>
        </div>
      </div>
    </div>
  </div>

  <!-- ORDERS -->
  <div class="col-md-3 col-sm-6">
    <div class="card stat-card bg-white">
      <div class="card-body d-flex align-items-center">
        <div class="me-3 rounded-circle bg-black text-white d-flex align-items-center justify-content-center icon-circle">
          🧾
        </div>
        <div>
          <h6 class="text-muted mb-1">Active Orders</h6>
          <h3 class="mb-0 fw-bold"><?= $activeOrders ?></h3>
        </div>
      </div>
    </div>
  </div>

  <!-- SALES -->
  <div class="col-md-3 col-sm-6">
    <div class="card stat-card bg-white">
      <div class="card-body d-flex align-items-center">
        <div class="me-3 rounded-circle bg-danger text-white d-flex align-items-center justify-content-center icon-circle">
          ₱
        </div>
        <div>
          <h6 class="text-muted mb-1">Today's Sales</h6>
          <h3 class="mb-0 fw-bold">₱<?= number_format($todaySales, 2) ?></h3>
        </div>
      </div>
    </div>
  </div>

  <!-- DELIVERIES -->
  <div class="col-md-3 col-sm-6">
    <div class="card stat-card bg-white">
      <div class="card-body d-flex align-items-center">
        <div class="me-3 rounded-circle bg-dark text-white d-flex align-items-center justify-content-center icon-circle">
          🚚
        </div>
        <div>
          <h6 class="text-muted mb-1">Pending Deliveries</h6>
          <h3 class="mb-0 fw-bold"><?= $deliveries ?></h3>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- QUICK ACTIONS -->
<div class="card stat-card mb-4">
  <div class="card-header bg-black text-white fw-semibold">
    Quick Actions
  </div>
  <div class="card-body">
    <div class="d-flex flex-wrap gap-2">
      <a href="users.php" class="btn btn-danger">Manage Users</a>
      <a href="orders.php" class="btn btn-outline-dark">View Orders</a>
      <a href="menu.php" class="btn btn-outline-danger">Edit Menu</a>
      <a href="sales.php" class="btn btn-outline-dark">View Sales</a>
    </div>
  </div>
</div>

<!-- MENU LIST -->
<div class="card stat-card mb-4 border-0 shadow-sm">
  <div class="card-header bg-black text-white fw-semibold d-flex justify-content-between align-items-center rounded-top">
    <span>🍔 Menu Items</span>
    <a href="menu.php" class="btn btn-sm btn-outline-light">View All</a>
  </div>

  <div class="card-body">
    <div class="row g-4">

      <?php if (empty($menuList)): ?>
        <div class="col-12">
          <div class="text-center text-muted py-5 border rounded bg-light">
            🍽 No menu items available
          </div>
        </div>
      <?php endif; ?>

      <?php foreach ($menuList as $m): ?>
      <div class="col-lg-4 col-md-6">
        <div class="menu-card card h-100 border-0 shadow-sm">

          <!-- IMAGE -->
          <div class="menu-img-wrapper position-relative">
            <?php if (!empty($m['image']) && file_exists("../uploads/{$m['image']}")): ?>
              <img src="../uploads/<?= $m['image'] ?>" class="w-100">
            <?php else: ?>
              <div class="no-img">No Image</div>
            <?php endif; ?>

            <!-- CATEGORY BADGE -->
            <span class="badge category-badge">
              <?= htmlspecialchars($m['category']) ?>
            </span>
          </div>

          <!-- BODY -->
          <div class="card-body d-flex flex-column">
            <h6 class="fw-bold mb-1"><?= htmlspecialchars($m['name']) ?></h6>

            <div class="mt-auto d-flex justify-content-between align-items-center">
              <span class="price">
                ₱<?= number_format($m['price'], 2) ?>
              </span>
            </div>
          </div>

        </div>
      </div>
      <?php endforeach; ?>

    </div>
  </div>
</div>


<!-- SALES CHARTS -->
<div class="row g-4 mt-2">

  <div class="col-md-4">
    <div class="card chart-card shadow-sm">
      <div class="card-body">
        <h6 class="fw-bold mb-3">Daily Revenue (Last 30 Days)</h6>
        <canvas id="dailyChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card chart-card shadow-sm">
      <div class="card-body">
        <h6 class="fw-bold mb-3">Weekly Revenue (Last 12 Weeks)</h6>
        <canvas id="weeklyChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card chart-card shadow-sm">
      <div class="card-body">
        <h6 class="fw-bold mb-3">Monthly Revenue (Last 12 Months)</h6>
        <canvas id="monthlyChart"></canvas>
      </div>
    </div>
  </div>

</div>



<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<script>
const dailyCtx = document.getElementById('dailyChart').getContext('2d');
const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');

new Chart(dailyCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($dailyLabels) ?>,
        datasets: [{
            label: 'Revenue (₱)',
            data: <?= json_encode($dailyData) ?>,
            backgroundColor: 'rgba(40,167,69,0.6)',
            borderColor: 'rgba(40,167,69,1)',
            borderWidth: 1
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

new Chart(weeklyCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($weeklyLabels) ?>,
        datasets: [{
            label: 'Revenue (₱)',
            data: <?= json_encode($weeklyData) ?>,
            backgroundColor: 'rgba(0,123,255,0.2)',
            borderColor: 'rgba(0,123,255,1)',
            borderWidth: 2,
            fill: true,
            tension: 0.3
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

new Chart(monthlyCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($monthlyLabels) ?>,
        datasets: [{
            label: 'Revenue (₱)',
            data: <?= json_encode($monthlyData) ?>,
            backgroundColor: 'rgba(220,53,69,0.6)',
            borderColor: 'rgba(220,53,69,1)',
            borderWidth: 1
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>


<?php
$content = ob_get_clean(); // end content block

require 'layout.php'; // render base template
