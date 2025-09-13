<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/Exception.php';
require __DIR__ . '/PHPMailer/PHPMailer.php';
require __DIR__ . '/PHPMailer/SMTP.php';

function sendOrderEmail($toEmail, $toName, $orderID){
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'milankazi65@gmail.com';        // Gmail address
        $mail->Password = 'hsok jits iqfa bmhx';         // Gmail App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('milankazi65@gmail.com', 'Mobile Shop');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = "Order Successful - ID: $orderID";
        $mail->Body = "Dear $toName,<br>Your order (ID: $orderID) has been successfully placed.<br>Thank you for shopping with us!";

        $mail->send();
        return true;
    } catch (Exception $e){
        return false;
    }
}
?>
