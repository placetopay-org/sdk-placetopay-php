<?php

/**
 * Local portal to try the Checkout (PlacetoPay) and Gateway operations from the browser against the sandbox.
 *
 * php -S 127.0.0.1:8090 examples/portal/server.php
 * Open http://127.0.0.1:8090
 */

use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayServiceException;
use PlacetoPay\PlacetoPaySdk\Gateway;
use PlacetoPay\PlacetoPaySdk\PlacetoPay;

require_once __DIR__ . '/../bootstrap.php';

// The returnUrl must point to the address the portal is served on
define('PORTAL_URL', 'http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8090'));

// requestId of each session created, by the key of its returnUrl. Each request is a new PHP process, so they are kept
// on a file of the temporary directory
define('SESSIONS_FILE', sys_get_temp_dir() . '/placetopay-sdk-portal-sessions.json');

// The clients are created on the first use, so the portal starts with only one of them configured on the .env
function checkout(): PlacetoPay
{
    static $client = null;

    return $client ??= placetopay();
}

function gw(): Gateway
{
    static $client = null;

    return $client ??= gateway();
}

function sessions(): array
{
    return is_file(SESSIONS_FILE) ? (array)json_decode((string)file_get_contents(SESSIONS_FILE), true) : [];
}

function rememberSession(string $key, int $requestId): void
{
    file_put_contents(SESSIONS_FILE, json_encode([...sessions(), $key => $requestId]), LOCK_EX);
}

// Number of the form, as an integer when it has no decimals
function number(mixed $value): int|float
{
    return (float)$value == (int)$value ? (int)$value : (float)$value;
}

// Value of the form, only when it was filled
function filled(?string $value): ?string
{
    return $value === null || $value === '' ? null : $value;
}

// Amount of the form, only when it was filled, for the actions where it is optional
function optionalAmount(array $body, string $currency): ?array
{
    return ($body['amount'] ?? '') !== '' ? ['currency' => $body['currency'] ?? $currency, 'total' => number($body['amount'])] : null;
}

// The transaction stays on PENDING_CONFIRMATION until it is confirmed or cancelled
function confirmation(array $body): array
{
    return !empty($body['requiresConfirmation']) ? ['requiresConfirmation' => true] : [];
}

function card(array $body): array
{
    return [
        'number' => $body['cardNumber'] ?? '4110760000000081',
        'expiration' => $body['expiration'] ?? '12/29',
        'cvv' => $body['cvv'] ?? '123',
    ];
}

function token(array $body): array
{
    return ['token' => ['token' => $body['token'] ?? '']];
}

function gatewayPayer(array $body): array
{
    return [
        'documentType' => $body['documentType'] ?? 'CLRUT',
        'document' => $body['document'] ?? '11.111.111-1',
        'name' => $body['name'] ?? 'John',
        'surname' => $body['surname'] ?? 'Doe',
        'email' => $body['email'] ?? 'john.doe@example.com',
    ];
}

function gatewayPayment(array $body): array
{
    return [
        'reference' => $body['reference'] ?? reference(),
        'description' => $body['description'] ?? 'Testing direct payment',
        'amount' => ['currency' => $body['currency'] ?? 'CLP', 'total' => number($body['amount'] ?? 15000)],
    ];
}

// collect() charges without the user, so the payer is sent by the merchant
function collectPayer(array $body): array
{
    return [
        'name' => $body['name'] ?? 'Test',
        'surname' => $body['surname'] ?? 'Buyer',
        'email' => $body['email'] ?? 'test@example.com',
        'document' => $body['document'] ?? '1040035000',
        'documentType' => $body['documentType'] ?? 'CC',
    ];
}

function sessionPayment(array $body, string $description): array
{
    return [
        'reference' => reference('DEMO'),
        'description' => $body['description'] ?? $description,
        'amount' => ['currency' => $body['currency'] ?? 'COP', 'total' => number($body['amount'] ?? 50000)],
    ];
}

// The user comes back to /return/{key}, which shows the result of the session (and its token)
function session(array $request): mixed
{
    $key = bin2hex(random_bytes(16));
    $response = checkout()->request([
        'returnUrl' => PORTAL_URL . '/return/' . $key,
        'ipAddress' => '127.0.0.1',
        'userAgent' => USER_AGENT,
        ...$request,
    ]);

    if ($response->requestId()) {
        rememberSession($key, $response->requestId());
    }

    return $response;
}

function routes(): array
{
    return [
        // PlacetoPay (Checkout)
        '/api/placetopay/create' => fn (array $body) => session([
            'payment' => sessionPayment($body, 'Demo session'),
            'metadata' => confirmation($body),
        ]),

        '/api/placetopay/create-dispersion' => function (array $body) {
            $currency = $body['currency'] ?? 'COP';
            $principal = number($body['principalAmount'] ?? 30000);
            $agreement = number($body['agreementAmount'] ?? 20000);

            return session([
                'payment' => [
                    'reference' => reference('DISPERSION'),
                    'description' => $body['description'] ?? 'Demo dispersion',
                    'amount' => ['currency' => $currency, 'total' => $principal + $agreement],
                    'dispersion' => [
                        ['agreementType' => 'MERCHANT', 'amount' => ['currency' => $currency, 'total' => $principal]],
                        [
                            'agreement' => (int)($body['agreement'] ?? 0),
                            'agreementType' => $body['agreementType'] ?? 'MERCHANT',
                            'amount' => ['currency' => $currency, 'total' => $agreement],
                        ],
                    ],
                ],
                'metadata' => confirmation($body),
            ]);
        },

        '/api/placetopay/create-preauthorization' => fn (array $body) => session([
            'type' => 'checkin',
            'payment' => sessionPayment($body, 'Demo preauthorization'),
        ]),

        // Holds the funds with a token, without redirecting the user
        '/api/placetopay/create-preauthorization-token' => fn (array $body) => checkout()->collect([
            'type' => 'checkin',
            'payer' => collectPayer($body),
            'payment' => sessionPayment($body, 'Demo preauthorization with token'),
            'instrument' => token($body),
            'ipAddress' => '127.0.0.1',
            'userAgent' => USER_AGENT,
        ]),

        '/api/placetopay/create-subscription' => fn (array $body) => session([
            'subscription' => [
                'reference' => $body['reference'] ?? reference('SUB'),
                'description' => $body['description'] ?? 'Demo subscription',
            ],
        ]),

        '/api/placetopay/query' => fn (array $body) => checkout()->query((int)($body['requestId'] ?? 0)),

        '/api/placetopay/cancel' => fn (array $body) => checkout()->cancelSession((int)($body['requestId'] ?? 0)),

        '/api/placetopay/collect' => fn (array $body) => checkout()->collect([
            'payer' => collectPayer($body),
            'payment' => [
                'reference' => reference('COLLECT'),
                'description' => 'Collect via token',
                'amount' => ['currency' => $body['currency'] ?? 'COP', 'total' => number($body['amount'] ?? 10000)],
            ],
            'instrument' => token($body),
        ]),

        '/api/placetopay/reverse' => fn (array $body) => checkout()->reverse(
            (int)($body['internalReference'] ?? 0),
            optionalAmount($body, 'COP'),
        ),

        '/api/placetopay/checkout' => fn (array $body) => checkout()->checkout(
            (int)($body['internalReference'] ?? 0),
            optionalAmount($body, 'COP'),
        ),

        '/api/placetopay/reauthorize' => fn (array $body) => checkout()->reauthorize(
            (int)($body['internalReference'] ?? 0),
            ['currency' => $body['currency'] ?? 'COP', 'total' => number($body['amount'] ?? 0)],
        ),

        '/api/placetopay/confirm' => fn (array $body) => checkout()->confirm((int)($body['internalReference'] ?? 0)),

        '/api/placetopay/cancel-transaction' => fn (array $body) => checkout()->cancelTransaction((int)($body['internalReference'] ?? 0)),

        '/api/placetopay/token-information' => fn (array $body) => checkout()->tokenInformation(['instrument' => token($body)]),

        '/api/placetopay/instrument-information' => fn (array $body) => checkout()->instrumentInformation(['instrument' => token($body)]),

        '/api/placetopay/invalidate' => fn (array $body) => checkout()->invalidateToken(['instrument' => token($body)]),

        // Gateway
        '/api/gateway/information' => fn (array $body) => gw()->information([
            'instrument' => ['card' => ['number' => card($body)['number']]],
        ]),

        '/api/gateway/interests' => fn (array $body) => gw()->interests([
            'instrument' => [
                'card' => card($body),
                'credit' => array_filter([
                    'installment' => (int)($body['installment'] ?? 1),
                    'code' => filled($body['creditCode'] ?? null),
                    'type' => filled($body['creditType'] ?? null),
                    'groupCode' => filled($body['groupCode'] ?? null),
                    'kind' => filled($body['creditKind'] ?? null),
                ], fn ($value) => $value !== null),
            ],
            'payment' => gatewayPayment($body),
        ]),

        '/api/gateway/process' => fn (array $body) => gw()->process([
            'payer' => gatewayPayer($body),
            'instrument' => ['card' => card($body)],
            'payment' => gatewayPayment($body),
            'metadata' => confirmation($body),
            'ipAddress' => '127.0.0.1',
            'userAgent' => USER_AGENT,
        ]),

        '/api/gateway/process-dispersion' => function (array $body) {
            $payment = gatewayPayment($body);
            $currency = $payment['amount']['currency'];
            $principal = number($body['principalAmount'] ?? 5000);
            $agreement = number($body['agreementAmount'] ?? 10000);

            return gw()->process([
                'payer' => gatewayPayer($body),
                'instrument' => ['card' => card($body)],
                'payment' => [...$payment, 'amount' => ['currency' => $currency, 'total' => $principal + $agreement]],
                'dispersions' => [
                    [
                        'payment' => [
                            'agreementType' => 'MERCHANT',
                            'reference' => $payment['reference'] . '-1',
                            'amount' => ['currency' => $currency, 'total' => $principal],
                        ],
                    ],
                    [
                        'payment' => [
                            'agreement' => (int)($body['agreement'] ?? 0),
                            'agreementType' => $body['agreementType'] ?? 'MERCHANT',
                            'reference' => $payment['reference'] . '-2',
                            'amount' => ['currency' => $currency, 'total' => $agreement],
                        ],
                    ],
                ],
                'metadata' => confirmation($body),
                'ipAddress' => '127.0.0.1',
                'userAgent' => USER_AGENT,
            ]);
        },

        // Only holds the funds, capture them with checkout
        '/api/gateway/preauthorize' => fn (array $body) => gw()->process([
            'action' => 'checkin',
            'payer' => gatewayPayer($body),
            'instrument' => ['card' => card($body)],
            'payment' => gatewayPayment($body),
            'ipAddress' => '127.0.0.1',
            'userAgent' => USER_AGENT,
        ]),

        // Holds the funds with a token of Tokenize, without the card data
        '/api/gateway/preauthorize-token' => fn (array $body) => gw()->process([
            'action' => 'checkin',
            'payer' => gatewayPayer($body),
            'instrument' => token($body),
            'payment' => gatewayPayment($body),
            'ipAddress' => '127.0.0.1',
            'userAgent' => USER_AGENT,
        ]),

        '/api/gateway/process-token' => fn (array $body) => gw()->process([
            'payer' => gatewayPayer($body),
            'instrument' => token($body),
            'payment' => gatewayPayment($body),
            'ipAddress' => '127.0.0.1',
            'userAgent' => USER_AGENT,
        ]),

        '/api/gateway/tokenize' => fn (array $body) => gw()->tokenize([
            'payer' => gatewayPayer($body),
            'instrument' => ['card' => card($body)],
            'subscription' => ['reference' => reference('CARD'), 'description' => 'Main card'],
            'ipAddress' => '127.0.0.1',
            'userAgent' => USER_AGENT,
        ]),

        '/api/gateway/query' => fn (array $body) => gw()->query((int)($body['internalReference'] ?? 0)),

        '/api/gateway/search' => fn (array $body) => gw()->search(
            $body['reference'] ?? '',
            ['currency' => $body['currency'] ?? 'CLP', 'total' => number($body['amount'] ?? 15000)],
        ),

        '/api/gateway/refund' => fn (array $body) => gw()->refund(
            (int)($body['internalReference'] ?? 0),
            optionalAmount($body, 'CLP'),
            $body['authorization'] ?? '',
        ),

        '/api/gateway/checkout' => fn (array $body) => gw()->checkout(
            (int)($body['internalReference'] ?? 0),
            optionalAmount($body, 'CLP'),
            $body['authorization'] ?? '',
        ),

        '/api/gateway/reauthorize' => fn (array $body) => gw()->reauthorize(
            (int)($body['internalReference'] ?? 0),
            ['currency' => $body['currency'] ?? 'CLP', 'total' => number($body['amount'] ?? 0)],
            $body['authorization'] ?? '',
        ),

        '/api/gateway/confirm' => fn (array $body) => gw()->confirm((int)($body['internalReference'] ?? 0)),

        '/api/gateway/cancel' => fn (array $body) => gw()->cancel((int)($body['internalReference'] ?? 0)),

        '/api/gateway/reverse' => fn (array $body) => gw()->reverse((int)($body['internalReference'] ?? 0), $body['authorization'] ?? ''),

        '/api/gateway/invalidate' => fn (array $body) => gw()->invalidateToken(['instrument' => token($body)]),

        // Free JSON request: the JSON goes as it is to the method of the SDK chosen
        '/api/json' => function (array $body) {
            $methods = [
                'placetopay.request' => fn (array $data) => checkout()->request($data),
                'placetopay.collect' => fn (array $data) => checkout()->collect($data),
                'placetopay.transaction' => fn (array $data) => checkout()->transaction($data),
                'placetopay.tokenInformation' => fn (array $data) => checkout()->tokenInformation($data),
                'placetopay.instrumentInformation' => fn (array $data) => checkout()->instrumentInformation($data),
                'placetopay.invalidateToken' => fn (array $data) => checkout()->invalidateToken($data),
                'gateway.process' => fn (array $data) => gw()->process($data),
                'gateway.information' => fn (array $data) => gw()->information($data),
                'gateway.interests' => fn (array $data) => gw()->interests($data),
                'gateway.tokenize' => fn (array $data) => gw()->tokenize($data),
                'gateway.transaction' => fn (array $data) => gw()->transaction($data),
                'gateway.invalidateToken' => fn (array $data) => gw()->invalidateToken($data),
            ];

            $method = $body['method'] ?? '';
            if (!isset($methods[$method])) {
                throw new PlacetoPayException("Unknown method {$method}");
            }

            $data = json_decode($body['payload'] ?? '', true);
            if (!is_array($data)) {
                throw new PlacetoPayException('The JSON is not valid');
            }

            return $methods[$method]($data);
        },
    ];
}

function send(int $status, mixed $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
}

// The original error, for example a certificate or DNS problem
function describeCause(?Throwable $cause): ?string
{
    if (!$cause) {
        return null;
    }

    $inner = $cause->getPrevious();

    return implode(' · ', array_filter([$cause->getMessage(), $inner?->getMessage()]));
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($method === 'GET' && str_starts_with($path, '/return/')) {
    $requestId = sessions()[substr($path, strlen('/return/'))] ?? null;
    header('Location: ' . ($requestId ? "/?requestId={$requestId}#p2p-query" : '/?expired=1#p2p-query'), true, 302);

    return;
}

if ($method === 'GET' && $path === '/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');

    return;
}

$handler = $method === 'POST' ? (routes()[$path] ?? null) : null;
if (!$handler) {
    send(404, ['error' => 'Not found']);

    return;
}

try {
    $body = json_decode((string)file_get_contents('php://input'), true);
    send(200, $handler(is_array($body) ? $body : [])->toArray());
} catch (PlacetoPayServiceException $e) {
    send(502, [
        'error' => 'PlacetoPayServiceException',
        'message' => $e->getMessage(),
        'cause' => describeCause($e->getPrevious()),
    ]);
} catch (PlacetoPayException $e) {
    send(400, ['error' => 'PlacetoPayException', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    // For example a missing variable on the .env
    send(500, ['error' => $e::class, 'message' => $e->getMessage()]);
}
