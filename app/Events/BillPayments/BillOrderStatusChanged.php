<?php

namespace App\Events\BillPayments;

use App\Enums\BillOrderStatus;
use App\Models\BillOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BillOrderStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public BillOrder $order,
        public BillOrderStatus $from,
        public BillOrderStatus $to,
    ) {}
}
