<?php

namespace App\Http\Resources\Orders;

use App\Http\Resources\BaseCollection;

class OrderCollection extends BaseCollection
{
    /**
     * @var class-string
     */
    public $collects = OrderResource::class;
}

