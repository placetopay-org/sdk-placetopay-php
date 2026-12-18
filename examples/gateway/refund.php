<?php

/**
 * Refunds part of an approved transaction. Without an amount the whole transaction is refunded,
 * use reverse() instead to cancel it the same day it was made.
 */

require_once __DIR__ . '/../bootstrap.php';

// Replace them with the internalReference and authorization returned by process.php
$internalReference = 1519104649;
$authorization = '000000';

try {
    // The authorization of the original transaction is optional, send it when the service requires it to match
    $refund = gateway()->refund($internalReference, ['currency' => 'CLP', 'total' => 5000], $authorization);
    // gateway()->reverse($internalReference, $authorization);

    if ($refund->isApproved()) {
        print_r($internalReference . ' REFUNDED with internalReference ' . $refund->internalReference() . "\n");
    } else {
        print_r($internalReference . ' ' . $refund->status()->message() . "\n");
    }

    print_r($refund->toArray());
} catch (Exception $e) {
    var_dump($e->getMessage());
}
