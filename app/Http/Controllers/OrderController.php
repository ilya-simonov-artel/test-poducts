<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\OrderSearchRequest;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Requests\Orders\UpdateOrderStatusRequest;
use App\Http\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Throwable;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    public function search(OrderSearchRequest $request): JsonResponse
    {
        return $this->orderService
            ->search($request->toDto())
            ->response();
    }

    public function show(Order $order): JsonResponse
    {
        return (new OrderResource($this->orderService->show($order)))
            ->response();
    }

    /**
     * @throws Throwable
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createAndLoad($request->toDto());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->orderService->updateStatusAndLoad($request->toDto($order));

        return (new OrderResource($order))
            ->response();
    }
}
