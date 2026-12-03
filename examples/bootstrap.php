<?php

/**
 * The only purpose for this file its bootstrap the classes and generate a single point
 * to instanciate the PlacetoPay and Gateway classes.
 */
require_once __DIR__ . '/../vendor/autoload.php';

use PlacetoPay\PlacetoPaySdk\Gateway;
use PlacetoPay\PlacetoPaySdk\PlacetoPay;

/**
 * Instanciates the PlacetoPay (Checkout) object providing the login and tranKey, also the url that will be
 * used for the service.
 */
function placetopay(): PlacetoPay
{
    return new PlacetoPay([
        'login' => getenv('P2P_LOGIN'),
        'tranKey' => getenv('P2P_TRANKEY'),
        'baseUrl' => getenv('P2P_URL'),
    ]);
}

/**
 * Instanciates the Gateway object, it uses the credentials and url of a site enabled for the Gateway API.
 */
function gateway(): Gateway
{
    return new Gateway([
        'login' => getenv('P2P_GATEWAY_LOGIN'),
        'tranKey' => getenv('P2P_GATEWAY_TRANKEY'),
        'baseUrl' => getenv('P2P_GATEWAY_URL'),
    ]);
}
