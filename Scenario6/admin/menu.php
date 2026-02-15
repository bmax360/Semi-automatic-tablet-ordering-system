<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

// Fetch menu items
$menuItems = $conn->query("
    SELECT * FROM menu_items
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ===========================
   PAGE VARS
=========================== */
$title = "Menu Items";
$activePage = "menu";

ob_start();
?>

<style>
body {
  background: #f4f4f4;
}

/* Header */
.page-header {
  background: linear-gradient(135deg, #000, #b00000);
  color: #fff;
  padding: 20px 24px;
  border-radius: 14px;
}

/* Card */
.menu-card {
  border-radius: 16px;
  overflow: hidden;
}

/* Table */
.table thead {
  background: #000;
  color: #fff;
}

.table-hover tbody tr:hover {
  background-color: #fbeaea;
}

/* Image */
.menu-img {
  width: 60px;
  height: 60px;
  object-fit: cover;
  border-radius: 10px;
  border: 1px solid #ddd;
}

/* Price */
.price {
  color: #b00000;
  font-weight: 700;
}

/* Status */
.badge {
  padding: 6px 12px;
  font-weight: 600;
  border-radius: 50px;
}
</style>

<!-- PAGE HEADER -->
<div class="page-header d-flex justify-content-between align-items-center mb-4">
  <div>
    <h3 class="fw-bold mb-1">Menu Items</h3>
    <p class="mb-0 small opacity-75">Manage food and beverage items</p>
  </div>

  <a href="add_menu.php" class="btn btn-light fw-semibold">
    + Add Menu Item
  </a>
</div>

<!-- TABLE CARD -->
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
            <th class="text-end">Actions</th>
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

            <!-- IMAGE -->
            <td>
              <?php if (!empty($m['image']) && file_exists("../uploads/{$m['image']}")): ?>
                <img src="../uploads/<?= $m['image'] ?>" class="menu-img">
              <?php else: ?>
                <span class="text-muted small">No Image</span>
              <?php endif; ?>
            </td>

            <td>
              <div class="fw-semibold">
                <?= htmlspecialchars($m['name']) ?>
              </div>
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
              <span class="badge <?= $m['status'] === 'Available' ? 'bg-success' : 'bg-secondary' ?>">
                <?= $m['status'] ?>
              </span>
            </td>

            <td class="text-end">
              <a href="edit_menu.php?id=<?= $m['id'] ?>"
                 class="btn btn-sm btn-outline-warning me-1">
                Edit
              </a>

              <a href="delete_menu.php?id=<?= $m['id'] ?>"
                 class="btn btn-sm btn-outline-danger"
                 onclick="return confirm('Delete this menu item?');">
                Delete
              </a>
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
require 'layout.php';
