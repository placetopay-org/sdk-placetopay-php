<?php

namespace PlacetoPay\PlacetoPaySdk\Enums;

/**
 * Actions over a transaction accepted by the Gateway (POST gateway/transaction).
 */
enum GatewayAction: string
{
    case REVERSE = 'reverse';
    case REFUND = 'refund';
    case CHECKOUT = 'checkout';
    case REAUTHORIZATION = 'reauthorization';
    case CONFIRM = 'confirm';
    case CANCEL = 'cancel';
}
