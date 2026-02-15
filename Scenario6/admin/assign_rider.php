<?php
require '../auth/auth.php';
require '../config/db.php';
checkAdmin();

if(!isset($_GET['id'])) header("Location: deliveries.php");

$delivery_id = intval($_GET['id']);
$riders = $conn->query("SELECT id, username FROM users WHERE role_id=5 AND status='Active'")->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD']=='POST'){
    $rider_id = $_POST['rider_id'];
    $stmt = $conn->prepare("UPDATE deliveries SET rider_id=?, status='Out for Delivery' WHERE id=?");
    $stmt->execute([$rider_id, $delivery_id]);
    header("Location: deliveries.php");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Assign Rider</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
<h3>Assign Rider</h3>
<form method="POST">
  <div class="mb-3">
    <label>Select Rider</label>
    <select name="rider_id" class="form-control" required>
      <?php foreach($riders as $r): ?>
        <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['username']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">Assign</button>
  <a href="deliveries.php" class="btn btn-secondary">Cancel</a>
</form>
</div>

</body>
</html>
