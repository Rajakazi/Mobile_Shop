<?php
require_once '../config.php';
requireAdmin();

// handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    // get image to unlink
    $stmt = $mysqli->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        if ($row['image'] && file_exists('../uploads/'.$row['image'])) unlink('../uploads/'.$row['image']);
    }
    $stmt->close();

    $del = $mysqli->prepare("DELETE FROM products WHERE id = ?");
    $del->bind_param('i', $id);
    $del->execute();
    header('Location: products.php');
    exit;
}

$res = $mysqli->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
$products = $res->fetch_all(MYSQLI_ASSOC);
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin - Products</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="admin-top"><h1>Products</h1><div><a class="btn" href="product_add.php">Add product</a> <a href="index.php">Dashboard</a></div></header>

  <main class="admin-container">
    <table class="admin-table">
      <thead><tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($products as $p): ?>
          <tr>
            <td><?php echo $p['id']; ?></td>
            <td style="width:80px;">
              <?php if($p['image'] && file_exists('../uploads/'.$p['image'])): ?><img src="../uploads/<?php echo e($p['image']); ?>" style="max-width:70px;"><?php endif; ?>
            </td>
            <td><?php echo e($p['name']); ?></td>
            <td><?php echo e($p['category_name']); ?></td>
            <td>Rs. <?php echo number_format($p['price'],2); ?></td>
            <td><?php echo (int)$p['stock']; ?></td>
            <td>
              <a href="product_edit.php?id=<?php echo $p['id']; ?>">Edit</a> |
              <a href="products.php?action=delete&id=<?php echo $p['id']; ?>" onclick="return confirm('Delete product?')">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </main>
</body>
</html>
