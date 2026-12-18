<?php

/**
 * Credits and installments available for a card (a token works too) and the value of each installment.
 * Use it before process.php to let the user choose how to pay.
 */

require_once __DIR__ . '/../bootstrap.php';

$card = ['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'];

try {
    // Only the card number is needed to obtain the credits
    $information = gateway()->information(['instrument' => ['card' => ['number' => $card['number']]]]);

    foreach ($information->credits() as $credit) {
        print_r($credit->description() . ': ' . implode(', ', $credit->installments()) . "\n");
    }

    // Value of each installment, only when the card displays interests
    $credit = isset($information->credits()[0]) ? $information->credits()[0]->toCredit(3) : null;

    if ($credit && $information->displayInterest()) {
        $interests = gateway()->interests([
            'instrument' => ['card' => $card, 'credit' => $credit],
            'payment' => [
                'reference' => 'TEST_' . time(),
                'amount' => ['currency' => 'CLP', 'total' => 15000],
            ],
        ]);

        print_r('Installment: ' . $interests->installment() . ' Total: ' . $interests->total() . "\n");
    }

    print_r($information->toArray());
} catch (Exception $e) {
    var_dump($e->getMessage());
}
