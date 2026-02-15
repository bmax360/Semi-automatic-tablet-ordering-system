<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

if (!isset($_GET['id'])) {
    header("Location: menu.php");
    exit;
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM menu_items WHERE id=?");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) die("Menu item not found");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name     = trim($_POST['name']);
    $desc     = trim($_POST['description']);
    $price    = $_POST['price'];
    $category = trim($_POST['category']);
    $status   = $_POST['status'];

    $imageName = $item['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        if (!empty($item['image']) && file_exists("../uploads/{$item['image']}")) {
            unlink("../uploads/{$item['image']}");
        }
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $imageName = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/$imageName");
    }

    $stmt = $conn->prepare("
        UPDATE menu_items
        SET name=?, description=?, price=?, category=?, status=?, image=?
        WHERE id=?
    ");
    $stmt->execute([$name, $desc, $price, $category, $status, $imageName, $id]);

    header("Location: menu.php");
    exit;
}

/* ===========================
   PAGE VARS
=========================== */
$title = "Edit Menu Item";
$activePage = "menu";

/* ===========================
   CONTENT
=========================== */
ob_start();
?>

<style>
body { background: #f5f5f5; }

/* Page header */
.page-header {
  background: #b00000;
  color: #fff;
  padding: 20px 25px;
  border-radius: 12px;
  margin-bottom: 30px;
}

/* Card styling */
.card {
  border-radius: 16px;
  border: none;
  box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

/* Labels */
.form-label {
  font-weight: 600;
}

/* Buttons */
.btn-danger {
  background: #b00000;
  border: none;
}
.btn-danger:hover {
  background: #8a0000;
}

.btn-outline-secondary {
  border-color: #000;
  color: #000;
}
.btn-outline-secondary:hover {
  background: #000;
  color: #fff;
}
</style>

<!-- PAGE HEADER -->
<div class="page-header">
  <h3 class="fw-bold mb-1">Edit Menu Item</h3>
  <p class="mb-0">Update item details and availability</p>
</div>

<!-- FORM CONTAINER -->
<div class="row justify-content-center">
  <div class="col-lg-6 col-md-8">
    <div class="card shadow-sm">
      <div class="card-body p-4">

        <form method="POST" enctype="multipart/form-data">

          <!-- ITEM NAME -->
          <div class="mb-3">
            <label class="form-label">Item Name</label>
            <input type="text" name="name" class="form-control"
                   value="<?= htmlspecialchars($item['name']) ?>" required>
          </div>

          <!-- DESCRIPTION -->
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($item['description']) ?></textarea>
          </div>

          <!-- CATEGORY -->
          <div class="mb-3">
            <label class="form-label">Category</label>
            <input type="text" name="category" class="form-control"
                   value="<?= htmlspecialchars($item['category']) ?>" required>
          </div>

          <!-- PRICE & STATUS -->
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Price (₱)</label>
              <input type="number" step="0.01" name="price" class="form-control"
                     value="<?= $item['price'] ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Availability</label>
              <select name="status" class="form-select">
                <option value="Available" <?= $item['status']==='Available'?'selected':'' ?>>Available</option>
                <option value="Unavailable" <?= $item['status']==='Unavailable'?'selected':'' ?>>Unavailable</option>
              </select>
            </div>
          </div>

          <!-- IMAGE -->
          <div class="mb-4">
            <label class="form-label">Menu Image</label>
            <?php if (!empty($item['image']) && file_exists("../uploads/{$item['image']}")): ?>
              <div class="mb-2">
                <img src="../uploads/<?= $item['image'] ?>" width="120" class="rounded shadow-sm">
              </div>
            <?php endif; ?>
            <input type="file" name="image" class="form-control">
          </div>

          <!-- ACTION BUTTONS -->
          <div class="d-flex justify-content-between">
            <a href="menu.php" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-danger px-4">Update Item</button>
          </div>

        </form>

      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require 'layout.php';
