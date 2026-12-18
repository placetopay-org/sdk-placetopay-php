<?php

/**
 * Direct payment with the card data, without redirecting the user (requires PCI DSS compliance).
 * To pay with a token send 'instrument' => ['token' => ['token' => $token]] instead of the card.
 */

require_once __DIR__ . '/../bootstrap.php';

// Creating a random reference for the test
$reference = 'TEST_' . time();

$request = [
    'payer' => [
        'documentType' => 'CLRUT',
        'document' => '11.111.111-1',
        'name' => 'John',
        'surname' => 'Doe',
        'email' => 'john.doe@example.com',
    ],
    'instrument' => [
        'card' => ['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'],
        // Credit and installment chosen from information.php, without it a single installment is charged
        // 'credit' => ['code' => '1', 'type' => '03', 'groupCode' => 'X', 'installment' => 3],
    ],
    'payment' => [
        'reference' => $reference,
        'description' => 'Testing direct payment',
        'amount' => ['currency' => 'CLP', 'total' => 15000],
    ],
    // Add 'action' => 'checkin' to only hold the funds and capture them later with checkout()
    'ipAddress' => '127.0.0.1',
    'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
];

try {
    $transaction = gateway()->process($request);

    if ($transaction->processUrl()) {
        // The payment needs the user to continue on another page (3DS, OTP...)
        // header('Location: ' . $transaction->processUrl());
    }

    if ($transaction->isApproved()) {
        // STORE THE internalReference AND THE authorization, they are needed to query, refund or reverse it
        print_r($reference . " PAYMENT APPROVED\n");
        print_r('internalReference: ' . $transaction->internalReference() . "\n");
        print_r('authorization: ' . $transaction->authorization() . "\n");
    } else {
        print_r($reference . ' ' . $transaction->status()->message() . "\n");
    }

    print_r($transaction->toArray());
} catch (Exception $e) {
    var_dump($e->getMessage());
}
