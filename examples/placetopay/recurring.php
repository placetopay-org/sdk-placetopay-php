<?php

/**
 * Session that charges the payment and schedules the next ones automatically (recurring payments),
 * the payer with a Chilean RUT.
 */

require_once __DIR__ . '/../bootstrap.php';

$reference = 'TEST_' . time();

$request = [
    'payer' => [
        'documentType' => 'CLRUT',
        'document' => '11.111.111-1',
        'name' => 'John',
        'surname' => 'Doe',
        'email' => 'john.doe@example.com',
        'mobile' => '+56912345678',
    ],
    'payment' => [
        'reference' => $reference,
        'description' => 'Monthly plan',
        'amount' => [
            'currency' => 'CLP',
            'total' => 9990,
        ],
        'recurring' => [
            'periodicity' => 'M', // D, M or Y
            'interval' => 1,
            'nextPayment' => date('Y-m-d', strtotime('+1 month')),
            'maxPeriods' => 12, // -1 for no limit
            'notificationUrl' => 'http://example.com/recurring/notification',
        ],
    ],
    'expiration' => date('c', strtotime('+2 days')),
    'returnUrl' => 'http://example.com/response?reference=' . $reference,
    'ipAddress' => '127.0.0.1',
    'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/52.0.2743.116 Safari/537.36',
];

try {
    $response = placetopay()->request($request);

    if ($response->isSuccessful()) {
        // Redirect the client to the processUrl, then query the requestId when it comes back
        // $response->processUrl();
    } else {
        // $response->status()->message();
    }
    var_dump($response);
} catch (Exception $e) {
    var_dump($e->getMessage());
}
