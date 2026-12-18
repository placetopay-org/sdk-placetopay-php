<?php

/**
 * Invalidates a token so it can no longer be used, for example when the customer removes the card.
 */

require_once __DIR__ . '/../bootstrap.php';

// Replace it with the token returned by tokenize.php
$token = 'e07ca9986cf0ecac8a557322ab4c4fe0e2c8d9cbab4f1ab4a0d4c5b5f4c1e6d7';

try {
    // The subtoken works too: ['subtoken' => $subtoken]
    $response = gateway()->invalidateToken(['instrument' => ['token' => ['token' => $token]]]);

    if ($response->isSuccessful()) {
        print_r("TOKEN INVALIDATED\n");
    } else {
        // FAILED when the token does not exist
        print_r($response->status()->message() . "\n");
    }
} catch (Exception $e) {
    var_dump($e->getMessage());
}
