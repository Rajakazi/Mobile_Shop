<?php
require_once '../config.php';
requireAdmin();

$stats = [];
$stats['products'] = $mysqli->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'];
$stats['categories'] = $mysqli->query("SELECT COUNT(*) AS c FROM categories")->fetch_assoc()['c'];
$stats['orders'] = $mysqli->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'];
$stats['users'] = $mysqli->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin - Dashboard</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="admin-top">
    <h1>Admin Dashboard</h1>
    <div class="admin-nav">
      <span>Welcome, <?php echo e($_SESSION['admin_name']); ?></span> | <a href="logout.php">Logout</a>
    </div>
  </header>

  <main class="admin-container">
    <div class="cards">
      <div class="card">Products<br><strong><?php echo $stats['products']; ?></strong></div>
      <div class="card">Categories<br><strong><?php echo $stats['categories']; ?></strong></div>
      <div class="card">Orders<br><strong><?php echo $stats['orders']; ?></strong></div>
      <div class="card">Users<br><strong><?php echo $stats['users']; ?></strong></div>
    </div>

    <div class="admin-links">
      <a class="btn" href="products.php">Manage Products</a>
      <a class="btn" href="categories.php">Categories</a>
      <a class="btn" href="orders.php">Orders</a>
    </div>
  </main>
</body>
</html>
