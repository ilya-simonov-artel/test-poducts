<?php

namespace App\Http\Resources\Products;

use App\Http\Resources\BaseCollection;

class ProductCollection extends BaseCollection
{
    /**
     * @var class-string
     */
    public $collects = ProductResource::class;
}

