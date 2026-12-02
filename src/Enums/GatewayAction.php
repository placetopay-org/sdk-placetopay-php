<?php

namespace PlacetoPay\PlacetoPaySdk\Enums;

enum GatewayAction: string
{
    case REVERSE = 'reverse';
    case REFUND = 'refund';
    case CHECKOUT = 'checkout';
    case REAUTHORIZATION = 'reauthorization';
    case CONFIRM = 'confirm';
    case CANCEL = 'cancel';
}
