<?php

/**
 * Single point to create the PlacetoPay (Checkout) and Gateway clients of the examples, with the credentials
 * of the .env file of the root of the project (see .env.example) or the environment variables.
 */
require_once __DIR__ . '/../vendor/autoload.php';

use PlacetoPay\PlacetoPaySdk\Gateway;
use PlacetoPay\PlacetoPaySdk\PlacetoPay;

const USER_AGENT = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

loadEnv(__DIR__ . '/../.env');

/**
 * Loads the KEY=value lines of the file, the variables already defined on the environment are kept.
 */
function loadEnv(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, '"\'');

        if (getenv($name) === false) {
            putenv($name . '=' . $value);
        }
    }
}

function env(string $name): string
{
    $value = getenv($name);

    if ($value === false || $value === '') {
        throw new RuntimeException("Set {$name} on the .env file, see .env.example");
    }

    return $value;
}

/**
 * Random reference for the tests.
 */
function reference(string $prefix = 'TEST'): string
{
    return $prefix . '_' . (int)(microtime(true) * 1000);
}

/**
 * Instanciates the PlacetoPay (Checkout) object providing the login and tranKey, also the url that will be
 * used for the service.
 */
function placetopay(): PlacetoPay
{
    return new PlacetoPay([
        'login' => env('P2P_LOGIN'),
        'tranKey' => env('P2P_TRANKEY'),
        'baseUrl' => env('P2P_URL'),
    ]);
}

/**
 * Instanciates the Gateway object, it uses the credentials and url of a site enabled for the Gateway API.
 */
function gateway(): Gateway
{
    return new Gateway([
        'login' => env('P2P_GATEWAY_LOGIN'),
        'tranKey' => env('P2P_GATEWAY_TRANKEY'),
        'baseUrl' => env('P2P_GATEWAY_URL'),
    ]);
}
