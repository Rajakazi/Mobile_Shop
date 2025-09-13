<?php
require_once 'config.php';
if (session_status() == PHP_SESSION_NONE) session_start();

// eSewa verification endpoint (sandbox vs production — change accordingly)
$esewa_verify_url = 'https://esewa.com.np/epay/transrec'; // production path; test environment may differ

// get posted values from eSewa
$pid = $_POST['pid'] ?? '';
$amt = $_POST['amt'] ?? '';
$scd = $_POST['scd'] ?? ''; // merchant code

if (!$pid) {
    echo "Invalid verification request.";
    exit;
}

// Prepare verification params
$fields = [
    'amt' => $amt,
    'pid' => $pid,
    'scd' => $scd
];

// use curl to post to esewa verify
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $esewa_verify_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// eSewa returns XML — check if contains <response> or <status> ... simple check for 'Success'
$paid = false;
if ($response !== false && stripos($response, "Success") !== false) {
    $paid = true;
}

// Update order in DB where payment_ref = pid
$stmt = $mysqli->prepare("SELECT id FROM orders WHERE payment_ref = ?");
$stmt->bind_param('s', $pid);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $order_id = $row['id'];
    if ($paid) {
        $upd = $mysqli->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?");
        $upd->bind_param('i', $order_id);
        $upd->execute();
        $upd->close();

        // optionally send email/sms here using includes/send_email.php & send_sms.php
        // require 'includes/send_email.php'; sendOrderEmail(...)

        echo "<h2>Payment Successful</h2>";
        echo "<p>Order ID: " . htmlspecialchars($order_id) . "</p>";
        echo "<a href='index.php'>Back to Shop</a>";
    } else {
        echo "<h2>Payment Not Verified</h2>";
        echo "<p>Please contact support. Response from eSewa:</p><pre>" . htmlspecialchars($response) . "</pre>";
    }
} else {
    echo "Order not found for provided payment reference.";
}
$stmt->close();
