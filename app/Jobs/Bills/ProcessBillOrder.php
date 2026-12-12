<?php

namespace App\Jobs\Bills;

use App\Services\Bills\BillOrderProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

final class ProcessBillOrder implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 90;

    public function __construct(public readonly int $billOrderId)
    {
        $this->onQueue((string) config('bill-payments.queue', 'bill-payments'));
    }

    /** @return list<WithoutOverlapping> */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('bill-order:'.$this->billOrderId))
                ->expireAfter(180)
                ->dontRelease(),
        ];
    }

    public function handle(BillOrderProcessor $processor): void
    {
        $processor->process($this->billOrderId);
    }
}
