<?php

/**
 * Finds the transactions by your reference and amount, useful when the internalReference was lost
 * (for example a timeout on process.php).
 */

require_once __DIR__ . '/../bootstrap.php';

// Replace it with the reference sent on process.php
$reference = 'TEST_1733155200';

try {
    // The amount has to be the same sent on process.php
    $response = gateway()->search($reference, ['currency' => 'CLP', 'total' => 15000]);

    if ($transaction = $response->lastApprovedTransaction()) {
        print_r($reference . ' APPROVED with internalReference ' . $transaction->internalReference() . "\n");
    } else {
        print_r($reference . ' has ' . count($response->transactions()) . " transactions, none approved\n");
    }

    print_r($response->toArray());
} catch (Exception $e) {
    var_dump($e->getMessage());
}
