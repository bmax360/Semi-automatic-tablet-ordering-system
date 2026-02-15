<?php
session_start();
require '../config/db.php';

/* =========================
   AUTH CHECK (CUSTOMER)
========================= */
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 7) {
    header("Location: ../auth/customer_login.php");
    exit;
}

/* =========================
   FETCH USER INFO
========================= */
$stmt = $conn->prepare("SELECT username, phone, address FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

/* =========================
   CART INIT
========================= */
$_SESSION['cart'] ??= [];

/* =========================
   ADD TO CART
========================= */
if (isset($_POST['add_to_cart'])) {
    $id  = (int)$_POST['menu_id'];
    $qty = max(1, (int)$_POST['quantity']);

    if (!isset($_SESSION['cart'][$id])) {
        $stmt = $conn->prepare("SELECT * FROM menu_items WHERE id=? AND status='Available'");
        $stmt->execute([$id]);
        if ($m = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $_SESSION['cart'][$id] = [
                'id'    => $m['id'],
                'name'  => $m['name'],
                'price' => $m['price'],
                'image' => $m['image'],
                'qty'   => 0
            ];
        }
    }
    $_SESSION['cart'][$id]['qty'] += $qty;
}

/* =========================
   REMOVE ITEM FROM CART
========================= */
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][(int)$_GET['remove']]);
    header("Location: index.php");
    exit;
}


/* =========================
   HIDE DELIVERY STATUS
========================= */
if (isset($_POST['hide_status'])) {
    $_SESSION['hide_delivery_status'] = true;
    header("Location: index.php");
    exit;
}

/* =========================
   SUBMIT DELIVERY ORDER
========================= */
if (isset($_POST['submit_order']) && !empty($_SESSION['cart'])) {

    $total = 0;
    foreach ($_SESSION['cart'] as $c) {
        $total += $c['price'] * $c['qty'];
    }

    $stmt = $conn->prepare("
        INSERT INTO orders
        (user_id, order_name, order_type, payment_method, status, total, delivery_phone, delivery_address)
        VALUES (?, ?, 'Delivery', 'COD', 'Pending', ?, ?, ?)
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        $user['username'],
        $total,
        $user['phone'],
        $user['address']
    ]);

    $order_id = $conn->lastInsertId();

    $conn->prepare("INSERT INTO deliveries (order_id, status) VALUES (?, 'Pending')")->execute([$order_id]);

    $itemStmt = $conn->prepare("
        INSERT INTO order_items (order_id, menu_id, quantity, price)
        VALUES (?,?,?,?)
    ");
    foreach ($_SESSION['cart'] as $c) {
        $itemStmt->execute([$order_id, $c['id'], $c['qty'], $c['price']]);
    }

    $_SESSION['cart'] = [];
    header("Location: index.php");
    exit;
}

/* =========================
   FETCH LATEST DELIVERY
========================= */
$stmt = $conn->prepare("
    SELECT o.*, d.status AS delivery_status
    FROM orders o
    LEFT JOIN deliveries d ON o.id = d.order_id
    WHERE o.user_id = ?
      AND o.order_type = 'Delivery'
      AND o.paid = 0
    ORDER BY o.created_at DESC
    LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$latestOrder = $stmt->fetch(PDO::FETCH_ASSOC);

/* =========================
   FETCH MENU ITEMS
========================= */
$menu = $conn->query("SELECT * FROM menu_items WHERE status='Available' ORDER BY category, name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Online Ordering</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
  background:#f4f6f9;
  padding-top:80px;
}

/* NAVBAR */
.navbar {
  border-bottom:3px solid #dc3545;
}

/* MENU */
.menu-title {
  font-weight:800;
  letter-spacing:1px;
}
.menu-card {
  border-radius:14px;
  overflow:hidden;
  transition:.2s ease;
}
.menu-card:hover {
  transform:translateY(-4px);
  box-shadow:0 12px 25px rgba(0,0,0,.12);
}
.menu-card img {
  height:160px;
  object-fit:cover;
}

/* CART */
.cart-panel {
  position:fixed;
  top:95px;
  right:20px;
  width:360px;
  border-radius:16px;
  display:none;
  z-index:1050;
}
.cart-panel h5 {
  font-weight:800;
}
.list-group-item {
  border:none;
  border-bottom:1px dashed #ddd;
}

/* DELIVERY STATUS */
.status-card {
  border-left:6px solid #dc3545;
  border-radius:14px;
}

/* BUTTONS */
.btn-danger {
  background:#dc3545;
  border:none;
}
.btn-danger:hover {
  background:#bb2d3b;
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg bg-white fixed-top shadow-sm">
  <div class="container-fluid px-4">
    <span class="navbar-brand fw-bold text-danger">🍔 Donaldson Burger & Snack</span>
    <div class="ms-auto d-flex gap-2">
      <a href="account.php" class="btn btn-outline-dark btn-sm">Account</a>
      <a href="delivery_history.php" class="btn btn-outline-dark btn-sm">📜 History</a>
      <a href="../auth/logout.php" class="btn btn-dark btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container">

<!-- DELIVERY STATUS -->
<?php if ($latestOrder && empty($_SESSION['hide_delivery_status'])): ?>
<div class="card status-card shadow-sm mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h6 class="fw-bold mb-0">🚚 Delivery Status (Order #<?= $latestOrder['id'] ?>)</h6>
      <form method="POST">
        <button name="hide_status" class="btn btn-sm btn-outline-danger">✕</button>
      </form>
    </div>

    <?php
      $statusText = $latestOrder['delivery_status'] ?? $latestOrder['status'];
      $badge = match($statusText) {
        'Pending' => 'secondary',
        'Preparing' => 'warning',
        'Ready' => 'info',
        'Assigned' => 'primary',
        'Out for Delivery' => 'danger',
        'Delivered','Completed' => 'success',
        default => 'dark'
      };
    ?>
    <span class="badge bg-<?= $badge ?> fs-6 mb-2"><?= $statusText ?></span>

    <?php if ($statusText === 'Out for Delivery'): ?>
      <div class="alert alert-warning mt-3 text-center fw-semibold">
        ⏳ Waiting for rider to deliver & confirm payment
      </div>
    <?php endif; ?>


    <div class="small text-muted mt-2">
      📍 <?= htmlspecialchars($latestOrder['delivery_address']) ?><br>
      📞 <?= htmlspecialchars($latestOrder['delivery_phone']) ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- MENU -->
<h4 class="menu-title text-center mb-3">ONLINE MENU</h4>
<button class="btn btn-outline-danger btn-sm mb-4" onclick="toggleCart()">🛒 Your Order</button>

<div class="row g-4 justify-content-center">
<?php foreach($menu as $m): ?>
  <div class="col-md-4 col-lg-3">
    <div class="card menu-card h-100">
      <img src="../uploads/<?= htmlspecialchars($m['image']) ?>" alt="">
      <div class="card-body d-flex flex-column">
        <h6 class="fw-bold"><?= htmlspecialchars($m['name']) ?></h6>
        <p class="small text-muted"><?= htmlspecialchars($m['description']) ?></p>
        <div class="fw-bold text-danger mb-2">
          ₱<?= number_format($m['price'],2) ?>
        </div>
        <form method="POST" class="d-flex gap-2 mt-auto">
          <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
          <input type="number" name="quantity" value="1" min="1" class="form-control form-control-sm">
          <button name="add_to_cart" class="btn btn-danger btn-sm">Add</button>
        </form>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>

</div>

<!-- CART PANEL -->
<div class="card cart-panel shadow-lg" id="cartPanel">
<div class="card-body">
<h5 class="mb-3">🧾 Your Order</h5>

<?php if(empty($_SESSION['cart'])): ?>
<p class="text-muted">No items added.</p>
<?php else: ?>
<ul class="list-group mb-3">
<?php $total=0; foreach($_SESSION['cart'] as $c):
$sub=$c['price']*$c['qty']; $total+=$sub; ?>
<li class="list-group-item d-flex justify-content-between">
  <div>
    <strong><?= $c['name'] ?></strong><br>
    <small>x<?= $c['qty'] ?> — ₱<?= number_format($sub,2) ?></small>
  </div>
  <a href="?remove=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger">✕</a>
</li>
<?php endforeach; ?>
</ul>

<h6 class="fw-bold">Total: ₱<?= number_format($total,2) ?></h6>

<div class="alert alert-secondary small">
📞 <?= htmlspecialchars($user['phone']) ?><br>
📍 <?= htmlspecialchars($user['address']) ?>
</div>

<form method="POST">
<button name="submit_order" class="btn btn-success w-100 fw-bold">
Place Order
</button>
</form>
<?php endif; ?>
</div>
</div>

<script>
function toggleCart(){
  const c=document.getElementById('cartPanel');
  c.style.display=c.style.display==='block'?'none':'block';
}
</script>

</body>
</html>
