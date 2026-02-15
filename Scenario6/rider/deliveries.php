<?php
require '../auth/auth.php';
require '../config/db.php';

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 5) {
    die("Access denied");
}

$rider_id = $_SESSION['user_id'];

if (isset($_POST['update_status'])) {
    $delivery_id = (int)$_POST['delivery_id'];

    // 🔒 Verify order is READY (kitchen-confirmed)
    $stmt = $conn->prepare("
        SELECT o.status
        FROM deliveries d
        JOIN orders o ON d.order_id = o.id
        WHERE d.id = ? AND d.rider_id = ?
    ");
    $stmt->execute([$delivery_id, $rider_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    // ❌ Block if not READY
    if (!$order || $order['status'] !== 'Ready') {
        $_SESSION['error'] = "Order is not ready for pickup yet.";
        header("Location: deliveries.php");
        exit;
    }

    // ✅ Allow start delivery
    $conn->prepare("
        UPDATE deliveries
        SET status = 'Out for Delivery'
        WHERE id = ?
        AND rider_id = ?
        AND status = 'Assigned'
    ")->execute([$delivery_id, $rider_id]);

    header("Location: deliveries.php");
    exit;
}


if (isset($_POST['mark_delivered'])) {
    $delivery_id = (int)$_POST['delivery_id'];
    $cash = (float)$_POST['cash'];

    // Fetch order
    $stmt = $conn->prepare("
        SELECT o.id, o.total
        FROM deliveries d
        JOIN orders o ON d.order_id = o.id
        WHERE d.id = ? AND d.rider_id = ?
    ");
    $stmt->execute([$delivery_id, $rider_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order || $cash < $order['total']) {
        $_SESSION['error'] = "Insufficient payment.";
        header("Location: deliveries.php");
        exit;
    }

    $change = $cash - $order['total'];

    $conn->beginTransaction();

    try {
        // Mark delivery completed
        $conn->prepare("
            UPDATE deliveries
            SET status = 'Delivered'
            WHERE id = ?
        ")->execute([$delivery_id]);

        // Mark order paid
        $conn->prepare("
            UPDATE orders
            SET paid = 1,
                payment_method = 'COD',
                change_amount = ?,
                paid_at = NOW(),
                status = 'Completed'
            WHERE id = ?
        ")->execute([$change, $order['id']]);

        // Insert sales log
        $conn->prepare("
            INSERT INTO sales_logs (order_id, amount, payment_method, created_at)
            VALUES (?, ?, 'COD', NOW())
        ")->execute([$order['id'], $order['total']]);

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Payment failed.";
    }

    header("Location: deliveries.php");
    exit;
}


$stmt = $conn->prepare("
    SELECT 
        d.id,
        d.status,
        o.id AS order_id,
        o.status AS order_status,
        o.delivery_address,
        o.delivery_phone,
        o.total,
        u.username AS customer_name
    FROM deliveries d
    JOIN orders o ON d.order_id = o.id
    JOIN users u ON o.user_id = u.id
    WHERE d.rider_id = ?
    ORDER BY d.id DESC
");

$stmt->execute([$rider_id]);
$deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Rider Deliveries</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f4f4f4; }
.navbar { border-bottom: 3px solid #dc3545; }
.card { border-radius: 12px; }
.table thead { background: #000; color: #fff; }
.badge-lg { font-size: 0.85rem; padding: 6px 12px; border-radius: 12px; font-weight: 600; }
.text-danger { font-weight: 700; }
.btn-primary { background: #dc3545; border: none; }
.btn-primary:hover { background: #bb2d3b; }
</style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark px-4">
  <span class="navbar-brand fw-bold">🚴 Rider Panel</span>
  <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
</nav>

<?php if (!empty($_SESSION['error'])): ?>
<div class="alert alert-warning">
  <?= $_SESSION['error']; unset($_SESSION['error']); ?>
</div>
<?php endif; ?>


<div class="container mt-4">

<h4 class="fw-bold mb-3 text-dark">My Deliveries</h4>

<div class="card shadow-sm">
<div class="card-body p-0">

<table class="table table-hover align-middle mb-0">
<thead>
<tr>
  <th>#</th>
  <th>Customer</th>
  <th>Address</th>
  <th>Phone</th>
  <th>Total</th>
  <th>Status</th>
  <th class="text-end">Action</th>
</tr>
</thead>
<tbody>

<?php if (empty($deliveries)): ?>
<tr>
  <td colspan="7" class="text-center text-muted py-4">
    No assigned deliveries yet.
  </td>
</tr>
<?php endif; ?>

<?php foreach ($deliveries as $d): ?>
<tr>
  <td>#<?= $d['order_id'] ?></td>
  <td class="fw-semibold"><?= htmlspecialchars($d['customer_name']) ?></td>
  <td><?= htmlspecialchars($d['delivery_address']) ?></td>
  <td><?= htmlspecialchars($d['delivery_phone']) ?></td>
  <td class="fw-bold text-danger">₱<?= number_format($d['total'],2) ?></td>
  <td>
    <span class="badge badge-lg
      <?= $d['status']=='Assigned' ? 'bg-warning text-dark' :
         ($d['status']=='Out for Delivery' ? 'bg-danger' : 'bg-success') ?>">
      <?= $d['status'] ?>
    </span>
  </td>
  <td class="text-end">

    <?php if ($d['status'] === 'Assigned'): ?>

      <?php if ($d['order_status'] !== 'Ready'): ?>
        <span class="text-muted small fw-semibold">
          ⏳ Waiting for kitchen
        </span>
      <?php else: ?>
        <form method="POST">
          <input type="hidden" name="delivery_id" value="<?= $d['id'] ?>">
          <button name="update_status" class="btn btn-primary btn-sm">
            🚚 Start Delivery
          </button>
        </form>
      <?php endif; ?>
    
    <?php elseif ($d['status'] === 'Out for Delivery'): ?>
      <form method="POST" class="d-flex gap-2 justify-content-end">
        <input type="hidden" name="delivery_id" value="<?= $d['id'] ?>">
        <input type="number"
               name="cash"
               step="0.01"
               min="<?= $d['total'] ?>"
               class="form-control form-control-sm"
               placeholder="Cash"
               required>
        <button name="mark_delivered" class="btn btn-success btn-sm">
          ✔ Delivered
        </button>
      </form>
    <?php endif; ?>



  </td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

</div>
</div>

</div>

</body>
</html>
