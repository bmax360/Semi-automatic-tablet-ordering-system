<?php
require '../auth/auth.php';
require '../config/db.php';

checkKitchen();

/* ==========================
   UPDATE ORDER STATUS
========================== */
if (isset($_POST['new_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];

    // Update order status
    $conn->prepare("UPDATE orders SET status=? WHERE id=?")
         ->execute([$new_status, $order_id]);

    /* ==========================
       TABLE STATUS (DINE-IN)
    ========================== */
    if ($new_status === 'Preparing') {
        $conn->prepare("
            UPDATE tables t
            JOIN orders o ON o.table_no = t.table_no
            SET t.status='Waiting'
            WHERE o.id=?
        ")->execute([$order_id]);
    }

    if ($new_status === 'Ready') {

        // 🔥 CREATE DELIVERY RECORD (DELIVERY ONLY)
        $conn->prepare("
            INSERT IGNORE INTO deliveries (order_id, status)
            SELECT id, 'Assigned'
            FROM orders
            WHERE id=? AND order_type='Delivery'
        ")->execute([$order_id]);

        // Table logic (dine-in only)
        $conn->prepare("
            UPDATE tables t
            JOIN orders o ON o.table_no = t.table_no
            SET t.status='Serving'
            WHERE o.id=? AND o.order_type='Dine-in'
        ")->execute([$order_id]);
    }

    header("Location: kitchen.php");
    exit;
}

/* ==========================
   DONE PREPARING BUTTON CLICK
========================== */
if (isset($_POST['done_preparing'])) {
    $order_id = (int)$_POST['order_id'];

    // Check order type
    $stmt = $conn->prepare("SELECT order_type FROM orders WHERE id=?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    // ✅ Only COMPLETE non-delivery orders
    if ($order && $order['order_type'] !== 'Delivery') {
        $conn->prepare("UPDATE orders SET status='Completed' WHERE id=?")
             ->execute([$order_id]);

        // Table cleanup (dine-in only)
        $conn->prepare("
            UPDATE tables t
            JOIN orders o ON o.table_no = t.table_no
            SET t.status='Cleaning'
            WHERE o.id=?
        ")->execute([$order_id]);
    }

    header("Location: kitchen.php");
    exit;
}


/* ==========================
   FETCH ACTIVE ORDERS
========================== */
$orders = $conn->query("
    SELECT 
        o.id,
        o.order_name,
        o.order_type,
        o.table_no,
        o.status,
        o.total,
        o.created_at,
        t.status AS table_status
    FROM orders o
    LEFT JOIN tables t ON o.table_no = t.table_no
    WHERE o.status IN ('Pending','Preparing')
    ORDER BY o.created_at ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* ==========================
   FETCH READY (DONE PREPARING) ORDERS
========================== */
$readyOrders = $conn->query("
    SELECT 
        o.id,
        o.order_name,
        o.order_type,
        o.table_no,
        o.status,
        o.total,
        o.created_at
    FROM orders o
    WHERE o.status = 'Ready'
    ORDER BY o.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ==========================
   FETCH ORDER ITEMS
========================== */
$orderItems = [];
$stmt = $conn->query("
    SELECT 
        oi.order_id,
        oi.quantity,
        oi.price,
        m.name
    FROM order_items oi
    JOIN menu_items m ON oi.menu_id = m.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status IN ('Pending','Preparing')
");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $orderItems[$row['order_id']][] = $row;
}

/* ==========================
   FETCH READY ORDER ITEMS
========================== */
$readyOrderItems = [];
$stmt = $conn->query("
    SELECT 
        oi.order_id,
        oi.quantity,
        oi.price,
        m.name
    FROM order_items oi
    JOIN menu_items m ON oi.menu_id = m.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Ready'
");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $readyOrderItems[$row['order_id']][] = $row;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kitchen Display</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f4f4f4;
    padding-top: 80px;
    font-family: 'Segoe UI', sans-serif;
}

/* NAVBAR */
.navbar {
    background: #000;
    border-bottom: 3px solid #dc3545;
}

/* HEADERS */
.section-title {
    font-weight: 800;
    letter-spacing: .5px;
}

/* ORDER CARD */
.card-order {
    border-radius: 16px;
    border: none;
    box-shadow: 0 10px 25px rgba(0,0,0,.08);
    transition: transform .2s;
}
.card-order:hover {
    transform: translateY(-4px);
}

/* BADGES */
.badge-status {
    font-size: .75rem;
    padding: 6px 10px;
}
.badge-pending { background: #6c757d; }
.badge-preparing { background: #ffc107; color:#000; }
.badge-ready { background: #dc3545; }

/* ITEMS */
.list-group-item {
    border: none;
    border-bottom: 1px dashed #ddd;
    padding: 8px 0;
}

/* BUTTONS */
.btn-red {
    background: #dc3545;
    border: none;
    color: #fff;
}
.btn-red:hover {
    background: #b02a37;
}

.btn-outline-red {
    border: 1px solid #dc3545;
    color: #dc3545;
}
.btn-outline-red:hover {
    background: #dc3545;
    color: #fff;
}

/* READY CARD */
.ready-card {
    border-left: 6px solid #dc3545;
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container-fluid px-4">
    <span class="navbar-brand fw-bold text-white">🍳 Kitchen Display</span>
    <div class="ms-auto d-flex align-items-center gap-3">
      <span class="text-white small">
        <?= htmlspecialchars($_SESSION['username']) ?>
      </span>
      <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container">

<!-- ACTIVE ORDERS -->
<h4 class="section-title mb-4">🔥 Active Orders</h4>

<?php if (empty($orders)): ?>
  <p class="text-muted">No active orders.</p>
<?php else: ?>
<div class="row g-4">
<?php foreach ($orders as $order): ?>
  <div class="col-md-6 col-lg-4">
    <div class="card card-order">
      <div class="card-body">

        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-bold mb-0">Order #<?= $order['id'] ?></h6>

          <span class="badge badge-status
            <?= $order['status']=='Pending' ? 'badge-pending' : 'badge-preparing' ?>">
            <?= $order['status'] ?>
          </span>
        </div>

        <div class="small text-muted mb-2">
          <?= htmlspecialchars($order['order_name']) ?>
        </div>

        <div class="mb-3 small">
          <span class="badge bg-dark"><?= $order['order_type'] ?></span>
          <?php if ($order['order_type']=='Dine-in'): ?>
            <span class="badge bg-secondary">Table <?= $order['table_no'] ?></span>
          <?php endif; ?>
          <span class="fw-bold text-danger ms-2">
            ₱<?= number_format($order['total'],2) ?>
          </span>
        </div>

        <ul class="list-group mb-3">
          <?php foreach ($orderItems[$order['id']] ?? [] as $item): ?>
            <li class="list-group-item d-flex justify-content-between">
              <span><?= $item['name'] ?> x<?= $item['quantity'] ?></span>
              <span>₱<?= number_format($item['price'],2) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>

        <form method="POST" class="d-grid">
          <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
          <?php if($order['status']=='Pending'): ?>
            <button name="new_status" value="Preparing" class="btn btn-outline-red btn-sm">
              Start Preparing
            </button>
          <?php elseif($order['status']=='Preparing'): ?>
            <button name="new_status" value="Ready" class="btn btn-red btn-sm">
              Mark as Ready
            </button>
          <?php endif; ?>
        </form>

      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<hr class="my-5">

<!-- READY ORDERS -->
<h4 class="section-title text-danger mb-4">✅ Ready for Serving / Pickup</h4>

<?php if (empty($readyOrders)): ?>
  <p class="text-muted">No ready orders.</p>
<?php else: ?>
<div class="row g-4">
<?php foreach ($readyOrders as $order): ?>
  <div class="col-md-6 col-lg-4">
    <div class="card card-order ready-card">
      <div class="card-body">

        <div class="d-flex justify-content-between mb-2">
          <h6 class="fw-bold">Order #<?= $order['id'] ?></h6>
          <span class="badge bg-danger">READY</span>
        </div>

        <div class="small text-muted mb-2">
          <?= htmlspecialchars($order['order_name']) ?>
        </div>

        <div class="mb-3 small">
          <span class="badge bg-dark"><?= $order['order_type'] ?></span>
          <?php if ($order['order_type']=='Dine-in'): ?>
            <span class="badge bg-secondary">Table <?= $order['table_no'] ?></span>
          <?php endif; ?>
          <span class="fw-bold text-danger ms-2">
            ₱<?= number_format($order['total'],2) ?>
          </span>
        </div>

        <ul class="list-group mb-3">
          <?php foreach ($readyOrderItems[$order['id']] ?? [] as $item): ?>
            <li class="list-group-item d-flex justify-content-between">
              <span><?= $item['name'] ?> x<?= $item['quantity'] ?></span>
              <span>₱<?= number_format($item['price'],2) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>

        <?php if ($order['order_type'] !== 'Delivery'): ?>
        <form method="POST" class="d-grid">
          <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
          <button name="done_preparing" class="btn btn-outline-dark btn-sm">
            ✔ Done / Clear
          </button>
        </form>
        <?php else: ?>
        <span class="text-muted small fw-semibold">
          🚚 Waiting for rider pickup
        </span>
        <?php endif; ?>


      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

