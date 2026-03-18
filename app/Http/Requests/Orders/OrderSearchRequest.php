<?php

namespace App\Http\Requests\Orders;

use App\DTO\OrderSearchData;
use App\Enums\OrderStatus;
use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class OrderSearchRequest extends BaseApiRequest
{
    public function rules(): array
    {
        $statuses = array_map(fn (OrderStatus $status) => $status->value, OrderStatus::cases());

        return [
            'status' => ['sometimes', Rule::in($statuses)],
            'customer_id' => ['sometimes', 'integer', 'exists:customers,id'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
            'sort_by' => ['nullable', 'required_with:sort_direction', Rule::in(['created_at', 'total_amount'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function toDto(): OrderSearchData
    {
        $status = $this->filled('status')
            ? $this->string('status')->toString()
            : null;

        $sortBy = $this->sortBy();
        $sortDirection = $this->sortDirection();

        return new OrderSearchData(
            $status,
            $this->has('customer_id') ? $this->integer('customer_id') : null,
            $this->filled('date_from') ? $this->date('date_from') : null,
            $this->filled('date_to') ? $this->date('date_to') : null,
            $this->perPage(),
            $this->page(),
            $sortBy,
            $sortBy ? $sortDirection : null,
        );
    }
}
