# PlacetoPay PHP SDK

With this code you will be able to quickly connect with the PlacetoPay Checkout service.

In order to see more comprehensive examples of how it works, please refer to the examples and the [documentation](https://docs-gateway.placetopay.com/)

### Migration from version 1

- [ ] Change the settings parameter `url` for `baseUrl`
- [ ] If you have set the `timeout` for rest then change it to the root of the settings
- [ ] `PlacetoPayServiceException` is thrown instead of returning an ERROR status response

## Installation

Requires PHP 8.1 or higher.

Using composer from your project

```
composer require placetopay/placetopay-sdk
```

Or If you just want to run the examples contained in this project run "composer install" to load the vendor autoload

## Usage

Create an object with the configuration required for that instance

```php 
$placetopay = new PlacetoPay\PlacetoPaySdk\PlacetoPay([
    'login' => 'YOUR_LOGIN', // Provided by PlacetoPay
    'tranKey' => 'YOUR_TRANSACTIONAL_KEY', // Provided by PlacetoPay
    'baseUrl' => 'https://THE_BASE_URL_TO_POINT_AT',
    'timeout' => 10, // (optional) 15 by default
    'algorithm' => 'sha256', // (optional) tranKey digest, sha256 by default as documented, sha1 is still accepted by Checkout
]);
```

The `api/gateway/*` operations (`tokenInformation()`, `instrumentInformation()`) always digest with sha256, the service rejects sha1 there.

### Creating a new Payment Request to obtain a Session Payment URL

Just provide the information of the payment needed and you will get a process url if its successful, for this example we are using the MINIMUM INFORMATION that needs to be provided, to see the full structure refer to the documentation or the example on [examples/placetopay/payment.php](examples/placetopay/payment.php)

```
$reference = 'COULD_BE_THE_PAYMENT_ORDER_ID";
$request = [
    'payment' => [
        'reference' => $reference,
        'description' => 'Testing payment',
        'amount' => [
            'currency' => 'USD',
            'total' => 120,
        ],
    ],
    'expiration' => date('c', strtotime('+2 days')),
    'returnUrl' => 'http://example.com/response?reference=' . $reference,
    'ipAddress' => '127.0.0.1',
    'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/52.0.2743.116 Safari/537.36',
];

$response = $placetopay->request($request);
if ($response->isSuccessful()) {
    // STORE THE $response->requestId() and $response->processUrl() on your DB associated with the payment order
    // Redirect the client to the processUrl or display it on the JS extension
    $response->processUrl();
} else {
    // There was some error so check the message and log it
    $response->status()->message();
}
```

### Obtain information about a previously created session

```
$response = $placetopay->query('THE_REQUEST_ID_TO_QUERY');

if ($response->isSuccessful()) {
    // In order to use the functions please refer to the PlacetoPay\PlacetoPaySdk\Message\RedirectInformation class

    if ($response->status()->isApproved()) {
        // The payment has been approved
    }
} else {
    // There was some error with the connection so check the message
    print_r($response->status()->message() . "\n");
}
```

### Refund a transaction

Without an amount the whole transaction is refunded, with one only that part.

```php
$placetopay->reverse($internalReference);
$placetopay->reverse($internalReference, ['currency' => 'COP', 'total' => 3000]);
```

### Cancel a session

Cancels a session the user has not completed, its status changes to `REJECTED`.

```php
$response = $placetopay->cancelSession($requestId);

if ($response->isSuccessful()) {
    $response->session()->status()->status(); // REJECTED
}
```

### Preauthorization (checkin, reauthorization and checkout)

Create the session with `type` set to `checkin`; once approved, the funds are held and the transaction can be adjusted or captured with its `internalReference`.

```php
$response = $placetopay->request([
    'type' => 'checkin',
    'payment' => ['reference' => $reference, 'description' => 'Hotel', 'amount' => ['currency' => 'USD', 'total' => 500]],
    // returnUrl, ipAddress, userAgent...
]);

// Adjust the held amount
$placetopay->reauthorize($internalReference, ['currency' => 'USD', 'total' => 700]);

// Capture it, a total of 0 releases the held funds
$response = $placetopay->checkout($internalReference, ['currency' => 'USD', 'total' => 650]);
$response->isApproved();
$response->payment(); // The resulting transaction
```

### Confirm or cancel a transaction

Sessions created with `'metadata' => ['requiresConfirmation' => true]` leave the transaction in `PENDING_CONFIRMATION` until the merchant decides.

```php
$placetopay->confirm($internalReference);
$placetopay->cancelTransaction($internalReference);
```

Every transaction action, including `reverse`, can also be sent with `$placetopay->transaction(['internalReference' => 123, 'action' => 'checkout', 'amount' => [...]])`, see `PlacetoPay\PlacetoPaySdk\Enums\TransactionAction`.

### Tokens

Use the token (or subtoken) obtained in a subscription session.

```php
$instrument = ['instrument' => ['token' => ['token' => $token]]];

// Franchise, last digits, bin, expiration and owner
$information = $placetopay->tokenInformation($instrument);
$information->token()->bin();

// Card type, credits and installments available to pay with the token
$information = $placetopay->instrumentInformation($instrument);
foreach ($information->credits() as $credit) {
    $credit->installments(); // [1, 2, 3, ...]
}

// Charge with the chosen credit and installments, without them a single installment is charged
$placetopay->collect([
    // payer, payment, ipAddress, userAgent...
    'instrument' => [
        'token' => ['token' => $token],
        'credit' => $information->credits()[0]->toCredit(3),
    ],
]);

// The token can no longer be used
$placetopay->invalidateToken($instrument)->isSuccessful();
```

## Gateway: direct payments

`PlacetoPay\PlacetoPaySdk\Gateway` charges a card or a token without redirecting the user. It takes the same settings, with the `baseUrl` of the Gateway API (not Checkout) and the credentials of a site enabled for it. Its requests are always digested with sha256.

Sending the card data requires the merchant to be PCI DSS compliant. The card number, cvv, pin, otp and password are masked on the logs.

```php
$gateway = new PlacetoPay\PlacetoPaySdk\Gateway([
    'login' => 'YOUR_LOGIN',
    'tranKey' => 'YOUR_TRANSACTIONAL_KEY',
    'baseUrl' => 'https://THE_GATEWAY_URL',
]);

$card = ['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'];

// Credits and installments available for the card (a token works too)
$credit = $gateway->information(['instrument' => ['card' => $card]])->credits()[0]->toCredit(3);

// Value of each installment
$gateway->interests([
    'instrument' => ['card' => $card, 'credit' => $credit],
    'payment' => ['reference' => $reference, 'amount' => ['currency' => 'CLP', 'total' => 15000]],
])->installment();

// Charge it, with 'action' => 'checkin' the funds are only held
$transaction = $gateway->process([
    'payer' => ['documentType' => 'CLRUT', 'document' => '11.111.111-1', 'name' => 'John', 'surname' => 'Doe', 'email' => 'john@doe.com'],
    'instrument' => ['card' => $card, 'credit' => $credit],
    'payment' => ['reference' => $reference, 'description' => 'Order', 'amount' => ['currency' => 'CLP', 'total' => 15000]],
    'ipAddress' => '127.0.0.1',
    'userAgent' => 'Mozilla/5.0 ...',
]);

$transaction->isApproved();
$transaction->internalReference(); // Store it to operate the transaction later
$transaction->processUrl(); // When the payment needs the user on another page (3DS, OTP...)
```

### Tokenize a card

Store the card on the Gateway and charge it later with the token, without charging it now. The `subscription.reference` identifies the card on your side.

```php
$response = $gateway->tokenize([
    'payer' => ['name' => 'John', 'surname' => 'Doe', 'email' => 'john@doe.com'],
    'instrument' => ['card' => $card],
    'subscription' => ['reference' => 'CUSTOMER_1_CARD', 'description' => 'Main card'],
    'ipAddress' => '127.0.0.1',
    'userAgent' => 'Mozilla/5.0 ...',
]);

if ($response->isTokenized()) {
    $token = $response->token()->token(); // Store it, also franchise(), lastDigits() and validUntil()
} else {
    $response->status()->message(); // REJECTED when the card could not be validated
}

$gateway->process([/* payer, payment... */ 'instrument' => ['token' => ['token' => $token]]]);

// The token can no longer be used, the subtoken works too. FAILED when the token does not exist
$gateway->invalidateToken(['instrument' => ['token' => ['token' => $token]]])->isSuccessful();
```

Split the charge among several agreements with `payment.dispersion`, each one comes back on `$transaction->dispersion()` or `$transaction->dispersionFor($agreement)`.

```php
$gateway->query($internalReference);
$gateway->search($reference, ['currency' => 'CLP', 'total' => 15000])->transactions(); // When the internalReference was lost

// The authorization of the original transaction is optional, send it when the service requires it to match
$gateway->reverse($internalReference, $authorization);
$gateway->refund($internalReference, ['currency' => 'CLP', 'total' => 5000], $authorization); // Without an amount, the whole transaction
$gateway->checkout($internalReference, ['currency' => 'CLP', 'total' => 12000], $authorization); // Capture a checkin
$gateway->reauthorize($internalReference, ['currency' => 'CLP', 'total' => 20000], $authorization);
$gateway->confirm($internalReference);
$gateway->cancel($internalReference);
```

See [examples/gateway](examples/gateway), one file per operation: [information.php](examples/gateway/information.php), [process.php](examples/gateway/process.php), [process-token.php](examples/gateway/process-token.php), [query.php](examples/gateway/query.php), [search.php](examples/gateway/search.php), [refund.php](examples/gateway/refund.php), [tokenize.php](examples/gateway/tokenize.php) and [invalidate-token.php](examples/gateway/invalidate-token.php). For a Checkout session with recurring payments see [examples/placetopay/recurring.php](examples/placetopay/recurring.php).
