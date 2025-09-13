<?php
require_once '../config.php';
requireAdmin();

// change status
if (isset($_POST['change_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $up = $mysqli->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $up->bind_param('si', $status, $order_id);
    $up->execute();
}

// view orders
$res = $mysqli->query("SELECT o.*, u.name as customer_name, u.email as customer_email FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC");
$orders = $res->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Orders</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="admin-top"><h1>Orders</h1><a href="index.php">Dashboard</a></header>
  <main class="admin-container">
    <?php if(empty($orders)): ?>
      <p>No orders yet.</p>
    <?php else: ?>
      <?php foreach($orders as $o): ?>
        <div class="order">
          <div class="order-head">
            <strong>Order #<?php echo $o['id']; ?></strong>
            <span>Customer: <?php echo e($o['customer_name']); ?> (<?php echo e($o['customer_email']); ?>)</span>
            <span>Placed: <?php echo $o['created_at']; ?></span>
            <span>Total: Rs. <?php echo number_format($o['total'],2); ?></span>
          </div>
          <?php
            $stmt = $mysqli->prepare("SELECT oi.*, p.name FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $stmt->bind_param('i', $o['id']); $stmt->execute();
            $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
          ?>
          <table class="small">
            <thead><tr><th>Product</th><th>Qty</th><th>Price</th></tr></thead>
            <tbody>
              <?php foreach($items as $it): ?>
                <tr><td><?php echo e($it['name']); ?></td><td><?php echo $it['quantity']; ?></td><td>Rs. <?php echo number_format($it['price'],2); ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>

          <form method="post">
            <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
            <label>Status:</label>
            <select name="status">
              <option value="pending" <?php if($o['status']=='pending') echo 'selected'; ?>>Pending</option>
              <option value="processing" <?php if($o['status']=='processing') echo 'selected'; ?>>Processing</option>
              <option value="shipped" <?php if($o['status']=='shipped') echo 'selected'; ?>>Shipped</option>
              <option value="delivered" <?php if($o['status']=='delivered') echo 'selected'; ?>>Delivered</option>
              <option value="cancelled" <?php if($o['status']=='cancelled') echo 'selected'; ?>>Cancelled</option>
            </select>
            <button type="submit" name="change_status">Update</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>
</body>
</html>
