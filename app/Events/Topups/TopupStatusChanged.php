<?php

namespace App\Events\Topups;

use App\Enums\TopupOrderStatus;
use App\Models\TopupOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TopupStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public TopupOrder $order,
        public TopupOrderStatus $from,
        public TopupOrderStatus $to,
    ) {}
}
