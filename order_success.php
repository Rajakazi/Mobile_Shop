<?php
require_once 'config.php';
if (session_status() == PHP_SESSION_NONE) session_start();

$order_id = $_SESSION['last_order_id'] ?? null;
if (!$order_id) {
    echo "No recent order found.";
    exit;
}

// fetch order
$stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo "<h2>Order Placed</h2>";
echo "<p>Order ID: " . htmlspecialchars($order['id']) . "</p>";
echo "<p>Total: Rs. " . number_format($order['total'],2) . "</p>";
echo "<p>Payment Method: " . htmlspecialchars($order['payment_method']) . "</p>";
echo "<p>Payment Status: " . htmlspecialchars($order['payment_status']) . "</p>";

// optionally send email or sms here if not already sent
// require 'includes/send_email.php'; sendOrderEmail(...)

unset($_SESSION['last_order_id']);
