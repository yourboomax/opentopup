<?php

namespace App\Fulfillment;

enum FulfillmentStatus: string
{
    case Success = 'success';
    case Pending = 'pending';
    case Failed = 'failed';
}
