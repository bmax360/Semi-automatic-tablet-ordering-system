<?php
// manager_layout.php
// Variables expected:
// $title
// $activePage
// $content
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= $title ?? 'Manager Panel' ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Custom Manager Styles (based on admin layout) -->
  <style>
    :root {
      --primary-red: #c1121f;
      --dark-black: #0b0b0b;
      --hover-blue: #0d0d0dff;
      --light-gray: #f5f6f8;
    }

    body {
      background-color: var(--light-gray);
      font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont;
    }

    .navbar {
      background: linear-gradient(90deg, var(--dark-black), var(--primary-red));
    }

    .navbar-brand {
      font-weight: 600;
      letter-spacing: 0.5px;
    }

    .sidebar {
      background-color: #ffffff;
      border-right: 1px solid #e0e0e0;
    }

    .sidebar h6 {
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 1rem;
      color: #888;
    }

    .sidebar .nav-link {
      color: #222;
      padding: 10px 15px;
      border-radius: 8px;
      margin-bottom: 5px;
      transition: all 0.25s ease;
      font-weight: 500;
    }

    .sidebar .nav-link:hover {
      background-color: var(--hover-blue);
      color: #fff;
      transform: translateX(4px);
    }

    .sidebar .nav-link.active {
      background-color: var(--primary-red);
      color: #fff;
      box-shadow: 0 4px 10px rgba(193,18,31,0.25);
    }

    main {
      animation: fadeIn 0.4s ease-in-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .card {
      border: none;
      border-radius: 14px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.06);
    }

    table thead {
      background-color: #f1f3f5;
    }

    @media (max-width: 768px) {
      aside {
        min-height: auto !important;
      }
      .sidebar .nav-link {
        text-align: center;
      }
    }
  </style>
</head>

<body>

<!-- TOP NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark px-4 py-2 shadow-sm">
  <a class="navbar-brand" href="dashboard.php">🍔 Donaldson Burger Restaurant Manager Panel</a>
  <div class="ms-auto text-white small">
    Logged in as: <strong>Manager</strong>
  </div>
</nav>

<div class="container-fluid">
  <div class="row">

    <!-- SIDEBAR -->
    <aside class="col-md-2 sidebar min-vh-100 p-3">
      <h6>Main Menu</h6>
      <ul class="nav flex-column">

        <li class="nav-item">
          <a class="nav-link <?= $activePage == 'dashboard' ? 'active' : '' ?>" href="manager_dashboard.php">Dashboard</a>
        </li>

        <li class="nav-item">
          <a class="nav-link <?= $activePage == 'menu' ? 'active' : '' ?>" href="manager_menu.php">Menu Items</a>
        </li>

        <li class="nav-item">
          <a class="nav-link <?= $activePage == 'orders' ? 'active' : '' ?>" href="manager_orders.php">Orders</a>
        </li>

        <li class="nav-item">
          <a class="nav-link <?= $activePage == 'sales' ? 'active' : '' ?>" href="manager_sales.php">Sales Logs</a>
        </li>

        <li class="nav-item">
          <a class="nav-link <?= $activePage == 'deliveries' ? 'active' : '' ?>" href="manager_deliveries.php">Deliveries</a>
        </li>

        <li class="nav-item mt-3">
          <a class="nav-link text-danger" href="../auth/logout.php">Logout</a>
        </li>
      </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="col-md-10 p-4">
      <?= $content ?>
    </main>

  </div>
</div>

</body>
</html>
