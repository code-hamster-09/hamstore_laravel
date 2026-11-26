<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendOrderPaidNotif implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $backoff = [5, 10, 20];

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function handle(): void
    {
        $order = $this->order;
        Log::info('Order paid',
            [
                'id' => $order->id,
                'total_sum' => $order->total_sum,
                'status' => $order->status,
            ]);
    }
}
