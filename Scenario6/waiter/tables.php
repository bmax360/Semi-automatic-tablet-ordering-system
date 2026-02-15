<?php
session_start();
require '../config/db.php';

// Allow only waiter (role_id = 4) OR admin (user id = 1)
if (!isset($_SESSION['role_id']) || ($_SESSION['role_id'] != 4 && $_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 6)) {
    die("Access denied");
}

/* =========================
   HANDLE DONE CLEANING
========================= */
if (isset($_POST['done_cleaning'])) {
    $table_no = (int)$_POST['table_no'];

    $conn->prepare("UPDATE tables SET status='Ready' WHERE table_no=?")
         ->execute([$table_no]);

    $conn->prepare("
        UPDATE orders 
        SET cleaned = 1 
        WHERE table_no = ? AND status = 'Completed'
    ")->execute([$table_no]);

    header("Location: tables.php");
    exit;
}

/* =========================
   FETCH TABLES
========================= */
$tables = $conn->query("SELECT table_no, status FROM tables ORDER BY table_no ASC")
               ->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   AUTO-UPDATE TABLE STATUS
========================= */
foreach ($tables as $table) {

    if ($table['status'] === 'Cleaning') continue;

    $stmt = $conn->prepare("
        SELECT status
        FROM orders
        WHERE table_no=? 
          AND order_type='Dine-in'
          AND cleaned = 0
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$table['table_no']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    $newStatus = 'Ready';
    if ($order) {
        switch ($order['status']) {
            case 'Pending':
            case 'Preparing':
                $newStatus = 'Waiting';
                break;
            case 'Ready':
                $newStatus = 'Serving';
                break;
            case 'Completed':
                $newStatus = 'Cleaning';
                break;
        }
    }

    if ($newStatus !== $table['status']) {
        $conn->prepare("UPDATE tables SET status=? WHERE table_no=?")
             ->execute([$newStatus, $table['table_no']]);
    }
}

/* =========================
   FETCH READY ORDERS
========================= */
$readyOrders = $conn->query("
    SELECT o.id, o.order_name, o.order_type, o.table_no, o.total
    FROM orders o
    WHERE o.status='Ready'
    ORDER BY o.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   FETCH READY ORDER ITEMS
========================= */
$readyOrderItems = [];
$stmt = $conn->query("
    SELECT oi.order_id, oi.quantity, oi.price, m.name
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
<title>Waiter Table Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #111; color: #fff; font-family: 'Segoe UI', sans-serif; }

/* Navbar */
.navbar { background: #000; border-bottom: 3px solid #b30000; }
.navbar-brand { font-weight: 700; }

/* Page header */
.container h3 { color: #fff; font-weight: 700; }

/* Table Cards */
.table-card {
    background: #1c1c1c; 
    border-radius: 16px;
    padding: 24px; 
    text-align: center; 
    box-shadow: 0 10px 25px rgba(0,0,0,0.3); 
    border-top: 6px solid #b30000; 
    transition: all .25s ease;
}

.table-card:hover { transform: translateY(-4px); }

.status-Ready { border-top-color: #198754; }
.status-Waiting { border-top-color: #ffc107; }
.status-Serving { border-top-color: #0dcaf0; }
.status-Cleaning { border-top-color: #dc3545; }

.status-text { font-weight: 600; letter-spacing: 0.5px; }

/* Cleaning button */
.btn-clean {
    background: #b30000; 
    border: none; 
    color: #fff;
    font-weight: 600;
}
.btn-clean:hover { background: #8f0000; }

/* Ready Orders Cards */
.ready-card {
    border-left: 6px solid #dc3545;
    background: #fff;
    color: #000;
    border-radius: 14px;
    padding: 20px;
    transition: transform .2s ease, box-shadow .2s ease;
}
.ready-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.2); }

.ready-card .badge { font-weight: 700; }

.list-group-item { border: none; padding: 8px 0; }

</style>
</head>
<body>

<nav class="navbar px-4 py-3">
    <span class="navbar-brand">🍽️ Waiter Dashboard</span>
    <div class="ms-auto d-flex align-items-center">
        <span class="me-3">Hello, <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="../auth/logout.php" class="btn btn-sm btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container mt-5">
    <h3 class="text-center mb-4">Table Management</h3>

    <!-- READY ORDERS BUTTON BELOW HEADER -->
    <div class="mb-4 text-center">
        <button class="btn btn-danger btn-lg fw-bold px-4 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#readyOrdersCollapse">
            ✅ Ready for Serving / Pickup (<?= count($readyOrders) ?>)
        </button>
    </div>

    <div class="collapse" id="readyOrdersCollapse">
        <div class="row g-4 mb-5">
        <?php if(empty($readyOrders)): ?>
            <p class="text-muted ms-3">No ready orders.</p>
        <?php else: ?>
            <?php foreach($readyOrders as $order): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="ready-card shadow-sm border-top border-danger">
                        <div class="d-flex justify-content-between mb-2">
                            <h6 class="fw-bold">Order #<?= $order['id'] ?></h6>
                            <span class="badge bg-danger">READY</span>
                        </div>
                        <div class="small text-muted mb-2"><?= htmlspecialchars($order['order_name']) ?></div>
                        <div class="mb-2">
                            <span class="badge bg-dark"><?= $order['order_type'] ?></span>
                            <?php if($order['order_type']=='Dine-in'): ?>
                                <span class="badge bg-secondary">Table <?= $order['table_no'] ?></span>
                            <?php endif; ?>
                            <span class="fw-bold text-danger ms-2">₱<?= number_format($order['total'],2) ?></span>
                        </div>
                        <ul class="list-group mb-2">
                            <?php foreach($readyOrderItems[$order['id']] ?? [] as $item): ?>
                                <li class="list-group-item d-flex justify-content-between bg-light text-dark rounded">
                                    <span><?= $item['name'] ?> x<?= $item['quantity'] ?></span>
                                    <span>₱<?= number_format($item['price'],2) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>

    <!-- TABLES -->
    <div class="row g-4 mb-5">
    <?php foreach ($tables as $table): ?>
        <div class="col-6 col-md-3">
            <div class="table-card status-<?= $table['status'] ?>">
                <h5 class="fw-bold">Table <?= $table['table_no'] ?></h5>
                <p class="status-text">Status: <?= $table['status'] ?></p>

                <?php if ($table['status'] === 'Cleaning'): ?>
                    <form method="POST">
                        <input type="hidden" name="table_no" value="<?= $table['table_no'] ?>">
                        <button name="done_cleaning" class="btn btn-clean btn-sm mt-2 w-100">
                            ✅ Done Cleaning
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
