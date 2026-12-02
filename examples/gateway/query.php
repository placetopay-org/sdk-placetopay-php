<?php

require_once __DIR__ . '/../bootstrap.php';

// Replace it with the internalReference returned by process.php
$internalReference = 1519104649;

try {
    $transaction = gateway()->query($internalReference);

    if ($transaction->isApproved()) {
        print_r($internalReference . " PAYMENT APPROVED\n");
    } else {
        print_r($internalReference . ' ' . $transaction->status()->message() . "\n");
    }

    print_r($transaction->toArray());
} catch (Exception $e) {
    var_dump($e->getMessage());
}
