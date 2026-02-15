<?php
session_start();
require 'config/db.php';

/* ===========================
   CART LOGIC
=========================== */
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* --------------------------
   ADD TO CART
--------------------------- */
if (isset($_POST['add_to_cart'])) {
    $id = (int)$_POST['menu_id'];
    $qty = max(1, (int)$_POST['quantity']);

    if (!isset($_SESSION['cart'][$id])) {
        $stmt = $conn->prepare("SELECT * FROM menu_items WHERE id=? AND status='Available'");
        $stmt->execute([$id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($item) {
            $_SESSION['cart'][$id] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'price' => $item['price'],
                'image' => $item['image'],
                'quantity' => 0
            ];
        }
    }

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity'] += $qty;
    }
}

/* --------------------------
   REMOVE ITEM
--------------------------- */
if (isset($_GET['remove'])) {
    $remove_id = (int)$_GET['remove'];
    unset($_SESSION['cart'][$remove_id]);
    header("Location: index.php");
    exit;
}

/* --------------------------
   NEXT ORDER
--------------------------- */
if (isset($_POST['next_order'])) {
    $_SESSION['cart'] = [];
    header("Location: index.php");
    exit;
}

/* --------------------------
   FETCH AVAILABLE TABLES
--------------------------- */
$tables = $conn->query("SELECT table_no FROM tables WHERE status != 'Cleaning' ORDER BY table_no ASC")->fetchAll(PDO::FETCH_ASSOC);

/* --------------------------
   SUBMIT ORDER
--------------------------- */
if (isset($_POST['submit_order']) && !empty($_SESSION['cart'])) {

    $order_type = $_POST['order_type'] ?? '';

    if (!in_array($order_type, ['Dine-in', 'Takeout'])) {
        die("Invalid order type.");
    }

    // Calculate total
    $total = array_reduce($_SESSION['cart'], fn($sum, $c) =>
        $sum + ($c['price'] * $c['quantity']), 0
    );

    /* ======================
       DINE-IN ONLY LOGIC
    ====================== */
    if ($order_type === 'Dine-in') {

        $table_no = trim($_POST['table_no'] ?? '');

        if ($table_no === '') {
            die("Table is required for Dine-in.");
        }

        // Validate table
        $stmt = $conn->prepare("SELECT id FROM tables WHERE table_no=?");
        $stmt->execute([$table_no]);
        if (!$stmt->fetch()) {
            die("Invalid table selected.");
        }

        $order_name = 'Table ' . $table_no;

    } else {
        // TAKEOUT
        $table_no   = null;
        $order_name = 'Takeout Order';
    }

    /* ======================
       CREATE ORDER
    ====================== */
    $stmt = $conn->prepare("
        INSERT INTO orders (user_id, order_name, order_type, table_no, payment_method, status, total)
        VALUES (NULL, ?, ?, ?, 'COD', 'Pending', ?)
    ");
    $stmt->execute([$order_name, $order_type, $table_no, $total]);

    $order_id = $conn->lastInsertId();

    /* ======================
       INSERT ITEMS
    ====================== */
    $insertItemStmt = $conn->prepare("
        INSERT INTO order_items (order_id, menu_id, quantity, price)
        VALUES (?, ?, ?, ?)
    ");

    foreach ($_SESSION['cart'] as $c) {
        $insertItemStmt->execute([
            $order_id,
            $c['id'],
            $c['quantity'],
            $c['price']
        ]);
    }

    /* ======================
       UPDATE TABLE (DINE-IN ONLY)
    ====================== */
    if ($order_type === 'Dine-in') {
    $conn->prepare("UPDATE tables SET status='Waiting' WHERE table_no=?")
         ->execute([$table_no]);
    }


    $_SESSION['cart'] = [];
    $success = true;
}


/* --------------------------
   FETCH MENU ITEMS
--------------------------- */
$menu = $conn->query("SELECT * FROM menu_items WHERE status='Available' ORDER BY category, name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tablet Ordering System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f4f6f9; padding-top: 75px; }
.navbar { border-bottom: 2px solid #dc3545; }
.menu-wrapper { max-width: 980px; }
.menu-title { font-weight: 800; letter-spacing: 1px; }
.menu-card { border-radius: 14px; overflow: hidden; transition: transform .2s ease, box-shadow .2s ease; }
.menu-card:hover { transform: translateY(-4px); box-shadow: 0 12px 25px rgba(0,0,0,0.12); }
.menu-card img { height: 155px; object-fit: cover; }
.menu-card .card-body { display: flex; flex-direction: column; }
.menu-card form { margin-top: auto; }
.cart-panel { position: fixed; top: 90px; right: 20px; width: 340px; border-radius: 16px; display: none; z-index: 1050; }
.cart-panel h5 { font-weight: 800; }
.list-group-item { border: none; border-bottom: 1px dashed #ddd; }
.btn-danger { background: #dc3545; border: none; }
.btn-danger:hover { background: #bb2d3b; }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white fixed-top shadow-sm">
  <div class="container-fluid px-4">
    <span class="navbar-brand fw-bold text-danger">🍔 Donaldson Burger & Snack</span>
    <div class="ms-auto d-flex gap-2">
      <?php if(isset($_SESSION['user_id'])): ?>
        <a href="auth/logout.php" class="btn btn-outline-dark btn-sm">Logout</a>
      <?php else: ?>
        <a href="auth/login.php" class="btn btn-dark btn-sm">Staff Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container menu-wrapper mt-4">
  <h4 class="menu-title text-center mb-4">MENU</h4>
  <button class="btn btn-outline-danger btn-sm fw-semibold mb-3" onclick="toggleCart()">🛒 Your Order</button>
  <div class="row g-4 justify-content-center">
    <?php foreach($menu as $m): ?>
      <div class="col-md-4 col-lg-3">
        <div class="card menu-card h-100">
          <img src="uploads/<?= htmlspecialchars($m['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($m['name']) ?>">
          <div class="card-body">
            <h6 class="fw-bold"><?= htmlspecialchars($m['name']) ?></h6>
            <p class="small text-muted mb-2"><?= htmlspecialchars($m['description']) ?></p>
            <div class="fw-bold text-danger mb-2">₱<?= number_format($m['price'],2) ?></div>
            <form method="POST" class="d-flex gap-2">
              <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
              <input type="number" name="quantity" class="form-control form-control-sm" min="1" value="1">
              <button name="add_to_cart" class="btn btn-danger btn-sm">Add</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card cart-panel shadow-lg" id="cartPanel">
  <div class="card-body">
    <h5 class="mb-3">🧾 Your Order</h5>
    <?php if(empty($_SESSION['cart'])): ?>
      <p class="text-muted">No items added.</p>
    <?php else: ?>
      <ul class="list-group mb-3">
        <?php $grand = 0; ?>
        <?php foreach($_SESSION['cart'] as $c): ?>
          <?php $sub = $c['price'] * $c['quantity']; $grand += $sub; ?>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <div>
              <strong><?= htmlspecialchars($c['name']) ?></strong><br>
              <small>x<?= $c['quantity'] ?> — ₱<?= number_format($sub,2) ?></small>
            </div>
            <a href="?remove=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger">✕</a>
          </li>
        <?php endforeach; ?>
      </ul>
      <h6 class="fw-bold mb-3">Total: ₱<?= number_format($grand,2) ?></h6>

      <form method="POST">
        <label class="fw-semibold small mb-1">Order Type</label>
        <select name="order_type" id="orderType" class="form-select mb-2" required onchange="toggleTableSelect()">
            <option value="">Select Order Type</option>
            <option value="Dine-in">🍽 Dine-in</option>
            <option value="Takeout">🥡 Takeout</option>
        </select>
        <div id="tableSelectWrapper">
            <select name="table_no" class="form-select mb-2">
                <option value="">Select Table</option>
                <?php foreach($tables as $t): ?>
                    <option value="<?= $t['table_no'] ?>">Table <?= $t['table_no'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>


        <input type="hidden" name="payment_method" value="COD">
        <div class="alert alert-info small mb-2">💵 Payment Method: <strong>Cash on Delivery (COD)</strong></div>

        <button name="submit_order" class="btn btn-success w-100 fw-bold">Submit Order</button>
      </form>

      <?php if(isset($success)): ?>
        <div class="alert alert-success mt-3">Order submitted successfully!</div>
        <form method="POST" class="mt-2">
          <button name="next_order" class="btn btn-outline-secondary w-100">➕ Next Order</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<script>
function toggleCart() {
    const cart = document.getElementById('cartPanel');
    cart.style.display = cart.style.display === 'block' ? 'none' : 'block';
}

function toggleTableSelect() {
    const type = document.getElementById('orderType').value;
    const tableDiv = document.getElementById('tableSelectWrapper');

    if (type === 'Dine-in') {
        tableDiv.style.display = 'block';
        tableDiv.querySelector('select').required = true;
    } else {
        tableDiv.style.display = 'none';
        tableDiv.querySelector('select').required = false;
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
