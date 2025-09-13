<?php
require_once 'vendor/autoload.php'; // if using Composer

use Twilio\Rest\Client;

function sendSMS($toNumber, $message){
    $sid = 'YOUR_TWILIO_ACCOUNT_SID';
    $token = 'YOUR_TWILIO_AUTH_TOKEN';
    $twilioNumber = 'YOUR_TWILIO_PHONE_NUMBER';

    $client = new Client($sid, $token);
    try {
        $client->messages->create(
            $toNumber,
            [
                'from' => $twilioNumber,
                'body' => $message
            ]
        );
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>
