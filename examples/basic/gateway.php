<?php

/**
 * Direct payment with the card data, without redirecting the user (requires PCI DSS compliance).
 * Flow: information (credits and installments) -> interests (optional) -> process -> query / search -> refund -> tokenize -> invalidateToken.
 */

require_once __DIR__ . '/../bootstrap.php';

$reference = 'TEST_' . time();
$amount = ['currency' => 'CLP', 'total' => 15000];
$card = ['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'];

try {
    // 1. Credits and installments available for the card
    $information = gateway()->information(['instrument' => ['card' => ['number' => $card['number']]]]);
    $credit = isset($information->credits()[0]) ? $information->credits()[0]->toCredit(3) : null;

    // 2. Value of each installment, only when the card displays interests
    if ($credit && $information->displayInterest()) {
        $interests = gateway()->interests([
            'instrument' => ['card' => $card, 'credit' => $credit],
            'payment' => ['reference' => $reference, 'amount' => $amount],
        ]);
        var_dump($interests->installment(), $interests->total());
    }

    // 3. Charge the card, add 'action' => 'checkin' to only hold the funds and capture them later with checkout()
    $transaction = gateway()->process([
        'payer' => [
            'documentType' => 'CLRUT',
            'document' => '11.111.111-1',
            'name' => 'John',
            'surname' => 'Doe',
            'email' => 'john.doe@example.com',
        ],
        'instrument' => array_filter(['card' => $card, 'credit' => $credit]),
        'payment' => [
            'reference' => $reference,
            'description' => 'Testing direct payment',
            'amount' => $amount,
        ],
        'ipAddress' => '127.0.0.1',
        'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
    ]);

    if ($transaction->processUrl()) {
        // The payment needs the user to continue on another page (3DS, OTP...)
        // header('Location: ' . $transaction->processUrl());
    }

    if ($transaction->isApproved()) {
        // STORE THE $transaction->internalReference() and $transaction->authorization()
        $internalReference = $transaction->internalReference();

        // 4. Query it later by its internal reference, or search it by your reference when the response was lost
        gateway()->query($internalReference);
        gateway()->search($reference, $amount)->lastApprovedTransaction();

        // 5. Refund part of it
        gateway()->refund($internalReference, ['currency' => 'CLP', 'total' => 5000]);

        // 6. Store the card to charge it later with the token, without charging it now
        $tokenization = gateway()->tokenize([
            'payer' => ['name' => 'John', 'surname' => 'Doe', 'email' => 'john.doe@example.com'],
            'instrument' => ['card' => $card],
            'subscription' => ['reference' => 'CARD_' . $reference, 'description' => 'Main card'],
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        ]);

        if ($tokenization->isTokenized()) {
            // STORE THE $tokenization->token()->token() and use it on process() as 'instrument' => ['token' => ['token' => ...]]
            var_dump($tokenization->token()->toArray());

            // 7. Invalidate it when the customer removes the card
            gateway()->invalidateToken(['instrument' => ['token' => ['token' => $tokenization->token()->token()]]]);
        }
    } else {
        // $transaction->status()->message();
    }

    var_dump($transaction->toArray());
} catch (Exception $e) {
    var_dump($e->getMessage());
}
