# PlacetoPay PHP SDK

With this code you will be able to quickly connect with the PlacetoPay services. The SDK offers two clients:

- [PlacetoPay: payment gateway](#placetopay-payment-gateway): use it when you want to use our payment gateway, the user is redirected to PlacetoPay to pay and comes back to your site.
- [Gateway: direct payments](#gateway-direct-payments): use it when you want to make the payments through the API, without redirecting the user.

In order to see more comprehensive examples of how it works, please refer to the examples and the [documentation](https://docs-gateway.placetopay.com/)

## Migration guide

See [Upgrading to the PHP 8.1 version](#upgrading-to-the-php-81-version) at the end of this document for the breaking changes introduced by this version.

## Installation

Requires PHP 8.1 or higher.

Using composer from your project

```
composer require placetopay/placetopay-sdk
```

Or If you just want to run the examples contained in this project run "composer install" to load the vendor autoload

## PlacetoPay: payment gateway

**When to use it:** when you want to use our payment gateway. You create a session, the user is redirected to PlacetoPay to choose the payment method and pay, and comes back to your site with the result. PlacetoPay handles the card data, so you don't need to be PCI DSS compliant.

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

**When to use it:** when you want to make the payments through the API. Your site collects the card data (or uses a token) and the payment is processed in the same request, without redirecting the user.

`PlacetoPay\PlacetoPaySdk\Gateway` charges a card or a token without redirecting the user. It takes the same settings, with the `baseUrl` of the Gateway API (not Checkout) and the credentials of a site enabled for it. Its requests are always digested with sha256.

Sending the card data requires the merchant to be PCI DSS compliant. The sensitive data is masked on the logs: the card number, expiration, cvv, pin, otp, password, the token and subtoken, and the authentication (only the login is logged).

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

// Mall (dispersion): send the agreements on 'dispersions', each one comes back with its own credits and interests.
// The credit of each agreement goes on its 'instrument', without one the credit of the parent applies.
$mall = [
    'instrument' => ['card' => $card],
    'payment' => ['reference' => $reference, 'amount' => ['currency' => 'CLP', 'total' => 1500]],
    'dispersions' => [
        ['payment' => ['agreementType' => 'MERCHANT', 'reference' => "{$reference}-1", 'amount' => ['currency' => 'CLP', 'total' => 500]]],
        ['payment' => ['agreement' => 12, 'agreementType' => 'MERCHANT', 'reference' => "{$reference}-2", 'amount' => ['currency' => 'CLP', 'total' => 1000]]],
    ],
];
$credits = $gateway->information($mall)->dispersions()[1]->credits(); // DispersionInformation per agreement
$mall['dispersions'][1]['instrument'] = ['credit' => $credits[0]->toCredit(3)];
$interests = $gateway->interests($mall)->dispersionFor(12); // null for the principal merchant
$interests->installment();

// Charge each store with the installments queried (like the installments of a Transbank mall): same reference,
// amount and credit, plus the interestQueryCode of its query, the Gateway signs the code with them
$mall['dispersions'][1]['metadata'] = ['interestQueryCode' => $interests->interestQueryCode()];
$gateway->process(['payer' => $payer, ...$mall])->dispersionFor(12)->isApproved();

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

Split the charge among several agreements with `dispersions` (each store with its own reference, credit and `interestQueryCode`, see the mall above) or with the legacy `payment.dispersion`, not both. Each one comes back on `$transaction->dispersion()` or `$transaction->dispersionFor($agreement)`, `null` for the principal merchant.

```php
$gateway->query($internalReference);
$gateway->search($reference, ['currency' => 'CLP', 'total' => 15000])->transactions(); // When the internalReference was lost

$gateway->reverse($internalReference, $authorization); // The authorization of the original transaction is required
// On the other actions the authorization is optional, send it when the service requires it to match
$gateway->refund($internalReference, ['currency' => 'CLP', 'total' => 5000], $authorization); // Without an amount, the whole transaction
$gateway->checkout($internalReference, ['currency' => 'CLP', 'total' => 12000], $authorization); // Capture a checkin
$gateway->reauthorize($internalReference, ['currency' => 'CLP', 'total' => 20000], $authorization);
$gateway->confirm($internalReference);
$gateway->cancel($internalReference);
```

See [examples/gateway](examples/gateway), one file per operation: [information.php](examples/gateway/information.php), [process.php](examples/gateway/process.php), [process-token.php](examples/gateway/process-token.php), [query.php](examples/gateway/query.php), [search.php](examples/gateway/search.php), [refund.php](examples/gateway/refund.php), [tokenize.php](examples/gateway/tokenize.php) and [invalidate-token.php](examples/gateway/invalidate-token.php). For a Checkout session with recurring payments see [examples/placetopay/recurring.php](examples/placetopay/recurring.php).

## Testing portal

[examples/portal](examples/portal) is a local page to try every Checkout and Gateway operation from the browser against
the sandbox, with a menu for each one. Copy `.env.example` to `.env` with the credentials of your sites (the examples
read it too), then run

```sh
php -S 127.0.0.1:8090 examples/portal/server.php
```

and open `http://127.0.0.1:8090`. After paying a session, Checkout returns to the portal, which shows the result of the
session and the token of the subscriptions.

## Upgrading to the PHP 8.1 version

This version requires **PHP 8.1 or higher** and introduces the following breaking changes. Integrations that only use
the `PlacetoPay` class with arrays (`request`, `query`, `collect`, `reverse`, `readNotification`) need to review mostly
the items marked with :warning:.

### Settings

- [ ] Change the settings parameter `url` for `baseUrl`
- [ ] If you have set the `timeout` for rest then change it to the root of the settings
- [ ] :warning: `PlacetoPayServiceException` is thrown instead of returning an `ERROR` status response, wrap the calls in a `try/catch`

### Checkout messages moved to the `Message\Placetopay` namespace

The requests and responses of the Checkout API moved from `PlacetoPay\PlacetoPaySdk\Message` to
`PlacetoPay\PlacetoPaySdk\Message\Placetopay`, next to the new `Message\Gateway` namespace of the Gateway API.

```php
// Before
use PlacetoPay\PlacetoPaySdk\Message\RedirectInformation;

// After
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectInformation;
```

- [ ] :warning: Update the `use` statements, type hints and `instanceof` checks of `CancelSessionResponse`, `CollectRequest`, `InstrumentInformation`, `InstrumentRequest`, `Notification`, `RedirectInformation`, `RedirectRequest`, `RedirectResponse`, `ReverseResponse`, `StatusResponse`, `TokenInformation`, `TransactionRequest` and `TransactionResponse`
- [ ] `Message\Placetopay\TransactionRequest` (Checkout, `api/transaction`) and `Message\Gateway\TransactionRequest` (Gateway, `gateway/transaction`) share the name, import the one of the API you use

### Entities are built with PHP 8 constructors

Entities and messages no longer receive an array in the constructor. They use constructor property promotion with
named arguments, and each one exposes a `fromArray()` factory that maps the service representation.

```php
// Before
$person = new Person(['name' => 'John', 'document' => '1040035000', 'documentType' => 'CC']);
$request = new RedirectRequest($data);

// After
$person = Person::fromArray(['name' => 'John', 'document' => '1040035000', 'documentType' => 'CC']);
$person = new Person(name: 'John', document: '1040035000', documentType: 'CC');
$request = RedirectRequest::fromArray($data);
```

- [ ] Replace every `new Entity($array)` with `Entity::fromArray($array)` or with named arguments
- [ ] `Notification` is created with `Notification::fromArray($data, $tranKey)` (or `$placetopay->readNotification($data)`)
- [ ] `CollectRequest` receives `instrument` and `provider`, any other named argument is forwarded to `RedirectRequest`
- [ ] The `LoaderTrait` and the `Entity::load()` / `Entity::loadEntity()` methods were removed, if you extended an entity map the attributes in your own `fromArray()`
- [ ] `Credit` requires the `installment` when built with its constructor, use `Credit::oneInstallment()` for a single installment. `code()`, `type()` and `groupCode()` return `?string`
- [ ] `Token::installments()` returns `?int` instead of a string

### Statuses and document types are enums

- [ ] Replace the `Status::ST_*` constants with the `StatusType` enum, e.g. `Status::ST_APPROVED` → `StatusType::APPROVED->value`
- [ ] Use `$status->type()` to obtain the `StatusType` of a status, unknown values resolve to `StatusType::UNKNOWN` through `StatusType::fromName()`
- [ ] `Status::quick()` accepts a `StatusType` or a string
- [ ] Replace the `DocumentHelper::TYPE_*` constants with the `DocumentType` enum, e.g. `DocumentHelper::TYPE_CC` → `DocumentType::CC->value`. The validation patterns are available through `DocumentType::pattern()`, `isValid()` and `isBusiness()`

### Identifiers are integers

- [ ] `PlacetoPay::query()` receives an `int` request id
- [ ] `PlacetoPay::reverse()` receives the `int` internal reference of the transaction, it now uses the `api/transaction` endpoint
- [ ] `RedirectResponse::requestId()` and `RedirectInformation::requestId()` return `?int`, `Notification::requestId()` returns `int`
- [ ] `Transaction::internalReference()` returns `?int`

### Stricter signatures

- [ ] Setters and helpers are typed (`setReference(string)`, `setLocale(string)`, `setFactor(float)`, ...), passing a wrong type raises a `TypeError`
- [ ] Fluent setters return `static`
- [ ] Optional nested entities return nullable values, e.g. `Transaction::amount(): ?AmountConversion`, `AmountConversion::from(): ?AmountBase`
- [ ] `CollectRequest::payer()` is inherited from `RedirectRequest` and returns `?Person`, the payer is still validated when the request is created
- [ ] Attributes not provided take a default value (empty string, `0`, `false` or `null`) instead of being left uninitialized


## License

The MIT License (MIT), see [LICENSE](LICENSE).
