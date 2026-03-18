<?php

namespace App\Http\Requests\Orders;

use App\DTO\UpdateOrderStatusData;
use App\Enums\OrderStatus;
use App\Http\Requests\BaseApiRequest;
use App\Models\Order;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends BaseApiRequest
{
    public function rules(): array
    {
        $statuses = array_map(fn (OrderStatus $status) => $status->value, OrderStatus::cases());

        return [
            'status' => ['required', Rule::in($statuses)],
        ];
    }

    public function toDto(Order $order): UpdateOrderStatusData
    {
        return new UpdateOrderStatusData(
            $order,
            $this->string('status')->toString()
        );
    }
}
