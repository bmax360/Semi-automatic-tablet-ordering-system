<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name     = trim($_POST['name']);
    $desc     = trim($_POST['description']);
    $price    = $_POST['price'];
    $category = trim($_POST['category']);
    $status   = $_POST['status'];

    $imageName = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $imageName = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/$imageName");
    }

    $stmt = $conn->prepare("
        INSERT INTO menu_items (name, description, price, category, status, image)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $desc, $price, $category, $status, $imageName]);

    header("Location: menu.php");
    exit;
}

$title = "Add Menu Item";
$activePage = "menu";

ob_start();
?>

<style>
body {
  background: #f4f4f4;
}

.card-form {
  border-radius: 16px;
  overflow: hidden;
  border: none;
  box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}

.card-header-custom {
  background: #000;
  color: #fff;
  padding: 18px 20px;
  font-weight: 700;
  border-left: 6px solid #dc3545;
}

.btn-danger-custom {
  background: #dc3545;
  border: none;
  font-weight: 600;
}

.btn-danger-custom:hover {
  background: #b12c3a;
}

.btn-outline-secondary-custom {
  border-color: #000;
  color: #000;
}

.btn-outline-secondary-custom:hover {
  background: #000;
  color: #fff;
}
</style>

<!-- PAGE HEADER -->
<div class="mb-4">
  <h3 class="fw-bold mb-1">Add Menu Item</h3>
  <p class="text-muted">Create a new food or beverage item</p>
</div>

<!-- FORM CONTAINER -->
<div class="row justify-content-center">
  <div class="col-lg-6 col-md-8">
    <div class="card card-form">
      <div class="card-header card-header-custom">
        New Menu Item
      </div>
      <div class="card-body p-4">

        <form method="POST" enctype="multipart/form-data">

          <!-- ITEM NAME -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Item Name</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Chicken Adobo" required>
          </div>

          <!-- DESCRIPTION -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Short description (optional)"></textarea>
          </div>

          <!-- CATEGORY -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Category</label>
            <input type="text" name="category" class="form-control" placeholder="e.g. Main Dish, Drinks" required>
          </div>

          <!-- PRICE & STATUS -->
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Price (₱)</label>
              <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Availability</label>
              <select name="status" class="form-select">
                <option value="Available">Available</option>
                <option value="Unavailable">Unavailable</option>
              </select>
            </div>
          </div>

          <!-- IMAGE -->
          <div class="mb-4">
            <label class="form-label fw-semibold">Menu Image</label>
            <input type="file" name="image" class="form-control">
          </div>

          <!-- ACTION BUTTONS -->
          <div class="d-flex justify-content-between">
            <a href="menu.php" class="btn btn-outline-secondary-custom">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4">Add Item</button>
          </div>

        </form>

      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require 'layout.php';
