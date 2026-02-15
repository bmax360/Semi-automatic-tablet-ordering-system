<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

if (!isset($_GET['id'])) {
    header("Location: orders.php");
    exit;
}

$id = (int) $_GET['id'];

/* =========================
   FETCH ORDER
========================= */
$stmt = $conn->prepare("
    SELECT 
        orders.*,
        users.username,
        users.email
    FROM orders
    JOIN users ON orders.user_id = users.id
    WHERE orders.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found");
}

/* =========================
   PAGE VARS
========================= */
$title = "Order #".$order['id'];
$activePage = "orders";

/* =========================
   CONTENT
========================= */
ob_start();
?>

<!-- BACK BUTTON -->
<div class="mb-4">
  <a href="orders.php" class="btn btn-outline-secondary btn-sm">
    ← Back to Orders
  </a>
</div>

<div class="row g-4">

  <!-- ORDER INFORMATION -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h4 class="fw-bold mb-3">Order #<?= $order['id'] ?></h4>

        <ul class="list-group list-group-flush mb-3">
          <li class="list-group-item">
            <strong>Customer:</strong> <?= htmlspecialchars($order['username']) ?>
          </li>
          <li class="list-group-item">
            <strong>Email:</strong> <?= htmlspecialchars($order['email']) ?>
          </li>
          <li class="list-group-item">
            <strong>Order Type:</strong> <?= $order['order_type'] ?>
          </li>
          <li class="list-group-item">
            <strong>Total:</strong> ₱<?= number_format($order['total'], 2) ?>
          </li>
          <li class="list-group-item">
            <strong>Status:</strong> 
            <span class="badge bg-info"><?= $order['status'] ?></span>
          </li>
          <li class="list-group-item">
            <strong>Date:</strong> <?= date('M d, Y h:i A', strtotime($order['created_at'])) ?>
          </li>
        </ul>

        <a href="orders.php" class="btn btn-outline-secondary w-100">
          Back to Orders
        </a>
      </div>
    </div>
  </div>

  <!-- UPDATE ORDER STATUS -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h5 class="fw-bold mb-3">Update Order Status</h5>

        <form method="POST" action="update_order.php">
          <input type="hidden" name="order_id" value="<?= $order['id'] ?>">

          <div class="mb-3">
            <label class="form-label fw-semibold">Status</label>
            <select name="status" class="form-select">
              <?php
              $statuses = ['Pending','Preparing','Ready','Completed','Cancelled'];
              foreach ($statuses as $s):
              ?>
                <option value="<?= $s ?>" <?= $order['status']==$s?'selected':'' ?>>
                  <?= $s ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="submit" class="btn btn-danger w-100">
            Update Status
          </button>
        </form>
      </div>
    </div>
  </div>

</div>


<?php
$content = ob_get_clean();
require 'layout.php';
