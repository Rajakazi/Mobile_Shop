<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$qty = max(1, isset($_POST['qty']) ? (int)$_POST['qty'] : 1);

// ensure product exists and has stock
$stmt = $mysqli->prepare("SELECT id, stock FROM products WHERE id = ?");
$stmt->bind_param('i', $product_id);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    header('Location: index.php');
    exit;
}
$product = $res->fetch_assoc();
$stmt->close();

$stock = (int)$product['stock'];
if ($stock <= 0) {
    header('Location: index.php');
    exit;
}
if ($qty > $stock) $qty = $stock;

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (isset($_SESSION['cart'][$product_id])) {
    $_SESSION['cart'][$product_id] = min($stock, $_SESSION['cart'][$product_id] + $qty);
} else {
    $_SESSION['cart'][$product_id] = $qty;
}

header('Location: cart.php');
exit;
