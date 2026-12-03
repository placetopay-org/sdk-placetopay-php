<?php

require_once __DIR__ . '/../bootstrap.php';

// Replace it with the requestId of the session created on payment.php ($response->requestId())
$requestId = 371;

try {
    $response = placetopay()->query($requestId);

    if ($response->isSuccessful()) {
        // In order to use the functions please refer to the RedirectInformation class

        if ($response->status()->isApproved()) {
            // The payment has been approved
            print_r($requestId . " PAYMENT APPROVED\n");
            // This is additional information about it
            print_r($response->toArray());
        } else {
            print_r($requestId . ' ' . $response->status()->message() . "\n");
        }

        print_r($response);
    } else {
        // There was some error with the connection so check the message
        print_r($response->status()->message() . "\n");
    }
} catch (Exception $e) {
    var_dump($e->getMessage());
}
