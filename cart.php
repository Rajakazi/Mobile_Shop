<?php
require_once 'config.php';

// safe session start if needed
if (session_status() == PHP_SESSION_NONE) session_start();

$place_errors = [];

// Update quantities
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'])) {
    foreach ($_POST['qty'] as $pid => $q) {
        $pid = (int)$pid; $q = max(0, (int)$q);
        if ($q === 0) {
            unset($_SESSION['cart'][$pid]);
        } else {
            $_SESSION['cart'][$pid] = $q;
        }
    }
    header('Location: cart.php');
    exit;
}

// Remove single
if (isset($_GET['remove'])) {
    $rid = (int)$_GET['remove'];
    if (isset($_SESSION['cart'][$rid])) unset($_SESSION['cart'][$rid]);
    header('Location: cart.php');
    exit;
}

// Place order (COD or eSewa)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    requireLogin();

    $address = trim($_POST['address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cod';

    if ($address === '') $place_errors[] = "Address is required.";
    if (empty($_SESSION['cart']) || count($_SESSION['cart']) === 0) $place_errors[] = "Your cart is empty.";

    if (empty($place_errors)) {
        $cart = $_SESSION['cart'];
        $ids = array_keys($cart);

        // begin transaction
        $mysqli->begin_transaction();
        try {
            // lock selected products
            $in = implode(',', array_fill(0, count($ids), '?'));
            $types = str_repeat('i', count($ids));
            $stmt = $mysqli->prepare("SELECT id, price, stock FROM products WHERE id IN ($in) FOR UPDATE");
            $stmt->bind_param($types, ...$ids);
            $stmt->execute();
            $res = $stmt->get_result();
            $products_info = [];
            while ($r = $res->fetch_assoc()) { $products_info[$r['id']] = $r; }
            $stmt->close();

            // compute total & check stock
            $place_total = 0;
            foreach ($cart as $pid => $q) {
                if (!isset($products_info[$pid])) throw new Exception("Product not found (id $pid).");
                if ($products_info[$pid]['stock'] < $q) throw new Exception("Not enough stock for product id $pid.");
                $place_total += $products_info[$pid]['price'] * $q;
            }

            // generate payment_ref (for eSewa) - create temporary unique token
            $payment_ref = null;
            if ($payment_method === 'esewa') {
                // generate unique pid — keep some prefix + time + random
                $payment_ref = 'ESW_' . time() . '_' . bin2hex(random_bytes(4));
            }

            // insert order (with payment_method, payment_status pending)
            $ins = $mysqli->prepare("INSERT INTO orders (user_id, total, address, payment_method, payment_status, payment_ref) VALUES (?, ?, ?, ?, ?, ?)");
            $uid = $_SESSION['user_id'];
            $status = ($payment_method === 'cod') ? 'pending' : 'pending';
            $ins->bind_param('idssss', $uid, $place_total, $address, $payment_method, $status, $payment_ref);
            if (!$ins->execute()) throw new Exception("Failed to create order: ".$mysqli->error);
            $order_id = $ins->insert_id;
            $ins->close();

            // insert order items & decrement stock
            $stmtItem = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmtUpd = $mysqli->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            foreach ($cart as $pid => $q) {
                $price = $products_info[$pid]['price'];
                $stmtItem->bind_param('iiid', $order_id, $pid, $q, $price);
                if (!$stmtItem->execute()) throw new Exception("Failed to insert item.");
                $stmtUpd->bind_param('ii', $q, $pid);
                if (!$stmtUpd->execute()) throw new Exception("Failed to update stock.");
            }
            $stmtItem->close(); $stmtUpd->close();

            $mysqli->commit();

            // clear cart only after redirect (if eSewa we keep order but clear cart)
            // set last order in session
            $_SESSION['last_order_id'] = $order_id;

            // If payment method is eSewa -> redirect to eSewa payment (POST)
            if ($payment_method === 'esewa') {
                // eSewa config — set your merchant code (scd) in config.php or here
                $esewa_merchant = 'YOUR_ESEWA_MERCHANT_CODE'; // e.g. 'EPAYTEST' or your scd
                $amount = $place_total; // amount must match
                $pid = $payment_ref; // our generated unique pid which we saved in order.payment_ref
                $success_url = 'https://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/esewa_success.php';
                $failure_url = 'https://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/esewa_fail.php';

                // Clear cart now (user will be redirected to payment)
                unset($_SESSION['cart']);

                // Auto-submit form to eSewa
                echo "<!doctype html><html><body>";
                echo "<p>Redirecting to eSewa...</p>";
                echo "<form id='esewa_form' method='POST' action='https://esewa.com.np/epay/main'>";
                echo "<input name='amt' type='hidden' value='".htmlspecialchars($amount, ENT_QUOTES)."'>";
                echo "<input name='pdc' type='hidden' value='0'>";
                echo "<input name='psc' type='hidden' value='0'>";
                echo "<input name='txAmt' type='hidden' value='0'>";
                echo "<input name='tAmt' type='hidden' value='".htmlspecialchars($amount, ENT_QUOTES)."'>";
                echo "<input name='pid' type='hidden' value='".htmlspecialchars($pid, ENT_QUOTES)."'>";
                echo "<input name='scd' type='hidden' value='".htmlspecialchars($esewa_merchant, ENT_QUOTES)."'>";
                echo "<input name='su' type='hidden' value='".htmlspecialchars($success_url, ENT_QUOTES)."'>";
                echo "<input name='fu' type='hidden' value='".htmlspecialchars($failure_url, ENT_QUOTES)."'>";
                echo "</form>";
                echo "<script>document.getElementById('esewa_form').submit();</script>";
                echo "</body></html>";
                exit;
            }

            // For COD or other immediate methods, clear cart and redirect to order success
            unset($_SESSION['cart']);
            header('Location: order_success.php');
            exit;

        } catch (Exception $ex) {
            $mysqli->rollback();
            $place_errors[] = "Order failed: " . $ex->getMessage();
        }
    }
}

// show cart items and totals (same as earlier)
$cart_items = [];
$total = 0.0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $mysqli->prepare("SELECT id, name, price, image FROM products WHERE id IN ($in)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $r['qty'] = $_SESSION['cart'][$r['id']];
        $r['subtotal'] = $r['price'] * $r['qty'];
        $total += $r['subtotal'];
        $cart_items[] = $r;
    }
    $stmt->close();
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Cart - Mobile Shop</title>
  <style>
    <style>
  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    background-color: #f0f2f5;
    color: #333;
    line-height: 1.6;
    margin: 0;
    padding: 2rem;
  }

  h2, h3 {
    color: #1a237e;
    border-bottom: 2px solid #e0e0e0;
    padding-bottom: 0.5rem;
    margin-bottom: 1.5rem;
  }

  .cart-container {
    background-color: #ffffff;
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  }

  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1.5rem;
  }

  th, td {
    text-align: left;
    padding: 1rem;
    border-bottom: 1px solid #e0e0e0;
  }

  th {
    background-color: #f5f5f5;
    color: #444;
    font-weight: 600;
  }

  tr:hover {
    background-color: #fafafa;
  }

  input[type="number"] {
    width: 60px;
    padding: 0.5rem;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-size: 1rem;
  }
   /* Base style for all input fields */
  input[type="text"],
  input[type="email"],
  input[type="password"],
  textarea {
    width: 100%;
    padding: 12px 15px;
    margin: 8px 0;
    display: inline-block;
    border: 1px solid #ccc;
    border-radius: 4px;
    box-sizing: border-box;
    font-size: 16px;
    transition: all 0.3s ease-in-out;
  }

  /* Focus and hover animation */
  input[type="text"]:focus,
  input[type="email"]:focus,
  input[type="password"]:focus,
  textarea:focus {
    border-color: #4a148c;
    box-shadow: 0 0 8px rgba(74, 20, 140, 0.3);
    outline: none;
    transform: scale(1.02);
  }

  /* Optional: Placeholder styling */
  ::-webkit-input-placeholder {
    color: #999;
    font-style: italic;
  }
  ::-moz-placeholder {
    color: #999;
    font-style: italic;
  }
  :-ms-input-placeholder {
    color: #999;
    font-style: italic;
  }
  :-moz-placeholder {
    color: #999;
    font-style: italic;
  }

  .cart-total {
    text-align: right;
    font-size: 1.25rem;
    font-weight: 700;
    margin-top: 1.5rem;
    color: #2e7d32;
  }

  button, .button-link {
    display: inline-block;
    padding: 0.75rem 1.5rem;
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    color: #ffffff;
    background-color: #4a148c;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.3s ease, transform 0.2s ease;
  }

  button:hover, .button-link:hover {
    background-color: #6a1b9a;
    transform: translateY(-2px);
  }

  .form-group {
    margin-bottom: 1.5rem;
  }

  label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #555;
  }

  input[type="email"], textarea, select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ccc;
    border-radius: 4px;
    box-sizing: border-box;
    font-size: 1rem;
  }

  .error-message {
    color: #d32f2f;
    background-color: #ffebee;
    border: 1px solid #ef9a9a;
    padding: 1rem;
    border-radius: 4px;
    margin-bottom: 1.5rem;
  }
  .error-message ul {
    margin: 0;
    padding-left: 1.5rem;
  }
</style>
  </style>
</head>
<body>

  <h2>Your Cart</h2>

  <?php if(!empty($cart_items)): ?>
    <form method="post">
      <table border="1" cellpadding="8" cellspacing="0">
        <tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th><th>Action</th></tr>
        <?php foreach($cart_items as $it): ?>
          <tr>
            <td><?php echo htmlspecialchars($it['name']); ?></td>
            <td>Rs. <?php echo number_format($it['price'],2); ?></td>
            <td><input type="number" name="qty[<?php echo $it['id']; ?>]" value="<?php echo $it['qty']; ?>" min="0"></td>
            <td>Rs. <?php echo number_format($it['subtotal'],2); ?></td>
            <td><a href="cart.php?remove=<?php echo $it['id']; ?>">Remove</a></td>
          </tr>
        <?php endforeach; ?>
      </table>

      <p><strong>Total: Rs. <?php echo number_format($total,2); ?></strong></p>
      <button type="submit" name="update_qty">Update Quantities</button>
    </form>
  <?php else: ?>
    <p>Your cart is empty.</p>
  <?php endif; ?>

  <h3>Place Order</h3>
  <?php if($place_errors): ?>
    <div style="color:red;"><ul><?php foreach($place_errors as $err) echo '<li>'.htmlspecialchars($err).'</li>'; ?></ul></div>
  <?php endif; ?>

  <?php if(!isLoggedIn()): ?>
    <p>Please <a href="login.php">login</a> to place the order.</p>
  <?php else: ?>
    <form method="post">
      <label>Email (for confirmation)</label><br>
      <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? $_SESSION['user_email'] ?? ''); ?>" required><br>

      <label>Shipping Address</label><br>
      <textarea name="address" rows="3" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea><br>

      <label>Payment Method</label><br>
      <select name="payment_method" required>
        <option value="cod">Cash On Delivery (COD)</option>
        <option value="esewa">eSewa (Online Payment)</option>
      </select><br><br>

      <button type="submit" name="place_order">Place Order</button>
    </form>
  <?php endif; ?>
 
</body>
</html>
