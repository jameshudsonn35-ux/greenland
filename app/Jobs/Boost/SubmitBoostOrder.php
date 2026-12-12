<?php

namespace App\Jobs\Boost;

use App\Services\Boost\BoostFulfilment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/** One try only: a provider order must never be sent twice. A stuck attempt is flagged by boost:sync-orders. */
final class SubmitBoostOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 90;

    public function __construct(public readonly int $itemId) {}

    public function handle(BoostFulfilment $fulfilment): void
    {
        $fulfilment->submit($this->itemId);
    }

    public function failed(?Throwable $e): void
    {
        if ($e !== null) {
            report($e);
        }
    }
}