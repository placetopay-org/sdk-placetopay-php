<?php

/**
 * Direct payment with a token obtained on tokenize.php, without the card data and without redirecting the user.
 * The token only works with the credentials of the site that tokenized the card.
 */

require_once __DIR__ . '/../bootstrap.php';

// Replace it with the token returned by tokenize.php
$token = 'e07ca9986cf0ecac8a557322ab4c4fe0e2c8d9cbab4f1ab4a0d4c5b5f4c1e6d7';

// Creating a random reference for the test
$reference = 'TEST_' . time();

try {
    // Credits and installments available for the token, the same as with the card number
    $information = gateway()->information(['instrument' => ['token' => ['token' => $token]]]);
    $credit = isset($information->credits()[0]) ? $information->credits()[0]->toCredit(1) : null;

    $transaction = gateway()->process([
        'payer' => [
            'documentType' => 'CLRUT',
            'document' => '11.111.111-1',
            'name' => 'John',
            'surname' => 'Doe',
            'email' => 'john.doe@example.com',
        ],
        'instrument' => array_filter([
            'token' => [
                'token' => $token,
                // 'cvv' => '123', // Only when the service requires it
            ],
            'credit' => $credit,
        ]),
        'payment' => [
            'reference' => $reference,
            'description' => 'Testing payment with a token',
            'amount' => ['currency' => 'CLP', 'total' => 15000],
        ],
        // Add 'action' => 'checkin' to only hold the funds and capture them later with checkout()
        'ipAddress' => '127.0.0.1',
        'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
    ]);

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
