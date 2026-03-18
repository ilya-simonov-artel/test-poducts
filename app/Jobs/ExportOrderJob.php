<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderExport;
use App\Models\OrderItem;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class ExportOrderJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(private readonly int $orderId)
    {
    }

    /**
     * @throws RequestException
     * @throws ConnectionException
     */
    public function handle(): void
    {
        $order = Order::with(['customer', 'items.product'])->findOrFail($this->orderId);

        $export = OrderExport::firstOrCreate(
            ['order_id' => $order->id],
            ['status' => 'pending', 'attempts' => 0]
        );

        $export->fill([
            'status' => 'pending',
            'attempts' => $export->attempts + 1,
            'last_attempt_at' => now(),
            'last_error' => null,
            'response_code' => null,
        ])->save();

        $payload = [
            'id' => $order->id,
            'status' => $order->status,
            'total_amount' => $order->total_amount,
            'customer' => [
                'id' => $order->customer->id,
                'name' => $order->customer->name,
                'email' => $order->customer->email,
                'phone' => $order->customer->phone,
            ],
            'items' => $order->items->map(static fn (OrderItem $item) => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total_price' => $item->total_price,
            ])->all(),
        ];

        try {
            $response = Http::post(config('order_export.url'), $payload);

            $export->update([
                'response_code' => $response->status(),
            ]);

            if (!$response->successful()) {
                $export->update([
                    'status' => 'failed',
                    'last_error' => $response->body(),
                ]);

                $response->throw();
            }

            $export->update([
                'status' => 'success',
            ]);
        } catch (Exception $exception) {
            $export->update([
                'status' => 'failed',
                'last_error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
