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

/*
|--------------------------------------------------------------------------
| TOGGLE AVAILABILITY
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $id = (int)$_POST['menu_id'];
    $status = $_POST['status'] === 'Available' ? 'Unavailable' : 'Available';

    $stmt = $conn->prepare("UPDATE menu_items SET status=? WHERE id=?");
    $stmt->execute([$status, $id]);

    header("Location: manager_menu.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH MENU ITEMS
|--------------------------------------------------------------------------
*/
$menuItems = $conn->query("
    SELECT * FROM menu_items
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| PAGE VARS
|--------------------------------------------------------------------------
*/
$title = "Menu Overview";
$activePage = "menu";

ob_start();
?>

<style>
body {
  background: #f4f4f4;
}

.page-header {
  background: linear-gradient(135deg, #198754, #0f5132);
  color: #fff;
  padding: 20px 24px;
  border-radius: 14px;
}

.menu-card {
  border-radius: 16px;
  overflow: hidden;
}

.table thead {
  background: #0f5132;
  color: #fff;
}

.table-hover tbody tr:hover {
  background-color: #e9f7ef;
}

.menu-img {
  width: 60px;
  height: 60px;
  object-fit: cover;
  border-radius: 10px;
  border: 1px solid #ddd;
}

.price {
  color: #198754;
  font-weight: 700;
}

.badge {
  padding: 6px 12px;
  font-weight: 600;
  border-radius: 50px;
}
</style>

<!-- PAGE HEADER -->
<div class="page-header d-flex justify-content-between align-items-center mb-4">
  <div>
    <h3 class="fw-bold mb-1">Menu Overview</h3>
    <p class="mb-0 small opacity-75">Monitor menu availability</p>
  </div>
</div>

<!-- MENU TABLE -->
<div class="card menu-card shadow-sm border-0">
  <div class="card-body p-0">

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Image</th>
            <th>Item Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>

        <tbody>
          <?php if (count($menuItems) === 0): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                No menu items available.
              </td>
            </tr>
          <?php endif; ?>

          <?php foreach ($menuItems as $m): ?>
          <tr>
            <td class="fw-semibold"><?= $m['id'] ?></td>

            <td>
              <?php if (!empty($m['image']) && file_exists("../uploads/{$m['image']}")): ?>
                <img src="../uploads/<?= $m['image'] ?>" class="menu-img">
              <?php else: ?>
                <span class="text-muted small">No Image</span>
              <?php endif; ?>
            </td>

            <td class="fw-semibold">
              <?= htmlspecialchars($m['name']) ?>
            </td>

            <td>
              <span class="badge bg-light text-dark border">
                <?= htmlspecialchars($m['category']) ?>
              </span>
            </td>

            <td class="price">
              ₱<?= number_format($m['price'], 2) ?>
            </td>

            <td>
              <span class="badge <?= $m['status']==='Available'?'bg-success':'bg-secondary' ?>">
                <?= $m['status'] ?>
              </span>
            </td>

            <td class="text-end">
              <form method="POST" class="d-inline">
                <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                <input type="hidden" name="status" value="<?= $m['status'] ?>">
                <button type="submit"
                        name="toggle_status"
                        class="btn btn-sm <?= $m['status']==='Available'?'btn-outline-danger':'btn-outline-success' ?>">
                  <?= $m['status']==='Available'?'Mark Unavailable':'Mark Available' ?>
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>

      </table>
    </div>

  </div>
</div>

<?php
$content = ob_get_clean();
require 'manager_layout.php';
