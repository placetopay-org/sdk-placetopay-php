<?php

/**
 * Stores the card to charge it later with the token, without charging it now (requires PCI DSS compliance).
 */

require_once __DIR__ . '/../bootstrap.php';

// Creating a random reference for the test, it identifies the card on your side
$reference = 'CARD_' . time();

$request = [
    'payer' => [
        'name' => 'John',
        'surname' => 'Doe',
        'email' => 'john.doe@example.com',
    ],
    'instrument' => [
        'card' => ['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'],
    ],
    'subscription' => [
        'reference' => $reference,
        'description' => 'Main card',
    ],
    'ipAddress' => '127.0.0.1',
    'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
];

try {
    $response = gateway()->tokenize($request);

    if ($response->isTokenized()) {
        // STORE THE token, charge it with process-token.php
        print_r($reference . " CARD TOKENIZED\n");
        print_r('token: ' . $response->token()->token() . "\n");
        print_r($response->token()->franchiseName() . ' ****' . $response->token()->lastDigits() . "\n");
    } else {
        // REJECTED when the card could not be validated
        print_r($reference . ' ' . $response->status()->message() . "\n");
    }

    print_r($response->toArray());
} catch (Exception $e) {
    var_dump($e->getMessage());
}
