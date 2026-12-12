<?php

namespace App\Livewire\Boost;

use App\Services\Boost\BoostOrderException;
use App\Services\Boost\BoostOrderService;
use App\Support\Boost\BoostStates;
use App\Support\Boost\OrderPresenter;
use App\Support\Marketplace\JsonColumn;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BoostOrderShow extends Component
{
    #[Locked]
    public string $number = '';

    public ?string $notice = null;

    public ?string $error = null;

    public function mount(string $number): void
    {
        $this->number = $number;
        abort_unless($this->row() !== null, 404);
    }

    public function cancelOrder(BoostOrderService $orders): void
    {
        $this->act(fn () => $orders->cancel(auth()->user(), $this->number));
    }

    public function requestRefill(BoostOrderService $orders): void
    {
        $this->act(fn () => $orders->refill(auth()->user(), $this->number));
    }

    private function act(callable $action): void
    {
        $this->notice = $this->error = null;

        try {
            $this->notice = $action();
        } catch (BoostOrderException $e) {
            $this->error = $e->getMessage();
        }
    }

    private function row(): ?object
    {
        return DB::table('orders as o')
            ->join('order_items as i', 'i.order_id', '=', 'o.id')
            ->leftJoin('provider_order_attempts as a', fn ($j) => $j->on('a.order_item_id', '=', 'i.id')->where('a.state', '!=', BoostStates::A_FAILED))
            ->leftJoin('provider_service_mappings as m', 'm.id', '=', 'a.provider_service_mapping_id')
            ->leftJoin('boost_services as s', 's.id', '=', 'i.boost_service_id')
            ->where('o.order_number', $this->number)->where('o.buyer_id', auth()->id())->where('i.fulfillment_mode', BoostStates::FULFILLMENT_MODE)
            ->orderByDesc('a.attempt_no')
            ->first(['o.id as order_id', 'o.order_number', 'o.status', 'o.total', 'o.currency_code', 'o.created_at', 'o.completed_at', 'o.metadata',
                'i.title_snapshot', 'i.quantity', 'i.target', 'i.options', 'a.state as attempt_state', 'a.quantity_delivered',
                'm.cancel_supported', 'm.refill_supported', 's.guarantee_days']);
    }

    public function render()
    {
        $o = $this->row();
        abort_unless($o !== null, 404);

        $options = JsonColumn::decode($o->options);
        $refills = array_values((array) ($options['refills'] ?? []));
        $meta = JsonColumn::decode($o->metadata);
        $delivered = $o->status === BoostStates::ORDER_COMPLETED ? (int) $o->quantity : (int) $o->quantity_delivered;
        $window = (int) ($o->guarantee_days ?: 30);
        $refillOpen = $o->status === BoostStates::ORDER_COMPLETED && $o->refill_supported && $o->completed_at
            && Carbon::parse($o->completed_at)->gte(now()->subDays($window));
        $cancelOpen = $o->status === BoostStates::ORDER_IN_PROGRESS && $o->cancel_supported
            && in_array($o->attempt_state, BoostStates::POLLED, true) && ! isset($options['cancel_requested_at']);

        $activity = DB::table('order_state_transitions')->where('order_id', $o->order_id)->orderByDesc('id')->limit(12)->get(['reason_code', 'created_at'])
            ->map(fn ($t) => ['text' => OrderPresenter::activity($t->reason_code), 'at' => $t->created_at])
            ->filter(fn ($t) => $t['text'] !== null)->values();

        return view('livewire.boost.boost-order-show', [
            'o' => $o, 'delivered' => $delivered, 'settled' => $meta['boost'] ?? null, 'refills' => $refills,
            'refillOpen' => $refillOpen, 'cancelOpen' => $cancelOpen, 'cancelRequested' => isset($options['cancel_requested_at']),
            'activity' => $activity, 'live' => in_array($o->status, BoostStates::ORDER_OPEN, true),
        ])->layout((string) config('boost.layout', 'layouts::app'), ['title' => __('Order :n', ['n' => $o->order_number])]);
    }
}
