<?php

namespace App\Livewire\Proxies;

use App\Enums\ProxyOrderStatus;
use App\Exceptions\ProxyCredentialAccessDeniedException;
use App\Models\ProxyCredential;
use App\Models\ProxyOrder;
use App\Models\User;
use App\Services\Proxies\ProxyCredentialRevealService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Proxy order details')]
class ProxyOrderShow extends Component
{
    #[Locked]
    public string $reference = '';

    #[Locked]
    public ?array $revealedCredential = null;

    public ?string $notice = null;

    public function mount(string $reference): void
    {
        $this->reference = $reference;
        $this->order;
    }

    #[Computed]
    public function order(): ProxyOrder
    {
        return ProxyOrder::query()
            ->where('reference', $this->reference)
            ->whereBelongsTo($this->user())
            ->with([
                'product:id,name',
                'country:id,name',
                'credentials:id,proxy_order_id,label,protocol,host,port,ip_address_masked,status,expires_at,reveal_count,last_revealed_at',
            ])
            ->firstOrFail();
    }

    public function revealCredential(int $credentialId, ProxyCredentialRevealService $revealService): void
    {
        $this->notice = null;
        $credential = $this->order->credentials()->findOrFail($credentialId);

        try {
            $details = $revealService->revealForOwner($credential, $this->user());
        } catch (ProxyCredentialAccessDeniedException $exception) {
            $this->notice = $exception->getMessage();
            $this->revealedCredential = null;

            return;
        }

        $this->revealedCredential = [
            'credential_id' => (int) $credential->getKey(),
            ...$details,
        ];

        unset($this->order);
    }

    public function hideCredentials(): void
    {
        $this->revealedCredential = null;
    }

    /** @return array{label: string, classes: string} */
    public function statusPresentation(ProxyOrderStatus $status): array
    {
        return match ($status) {
            ProxyOrderStatus::Active => ['label' => $status->label(), 'classes' => 'border-success/25 bg-success/10 text-success'],
            ProxyOrderStatus::Provisioning, ProxyOrderStatus::Pending => ['label' => $status->label(), 'classes' => 'border-info/25 bg-info/10 text-info'],
            ProxyOrderStatus::NeedsReview => ['label' => $status->label(), 'classes' => 'border-warning/25 bg-warning/10 text-warning'],
            ProxyOrderStatus::Failed, ProxyOrderStatus::Cancelled => ['label' => $status->label(), 'classes' => 'border-danger/25 bg-danger/10 text-danger'],
            default => ['label' => $status->label(), 'classes' => 'border-line bg-surface-2 text-muted'],
        };
    }

    /** @return list<array{label: string, detail: string, bar: string}> */
    public function progressPresentation(ProxyOrder $order): array
    {
        $copy = (array) config('proxies.copy.detail.progress', []);
        $setupState = match ($order->status) {
            ProxyOrderStatus::Pending => 'waiting',
            ProxyOrderStatus::Provisioning => 'in_progress',
            ProxyOrderStatus::NeedsReview => 'review',
            ProxyOrderStatus::Failed, ProxyOrderStatus::Cancelled => 'stopped',
            default => 'complete',
        };
        $setupBar = match ($setupState) {
            'in_progress' => 'bg-info',
            'review' => 'bg-warning',
            'stopped' => 'bg-danger',
            'complete' => 'bg-primary',
            default => 'bg-line',
        };
        $accessState = $order->credentials_delivered_at !== null
            ? 'complete'
            : match ($order->status) {
                ProxyOrderStatus::NeedsReview => 'review',
                ProxyOrderStatus::Failed, ProxyOrderStatus::Cancelled => 'stopped',
                default => 'waiting',
            };
        $expiresState = $order->expires_at?->isPast() ? 'expired' : 'upcoming';

        return [
            [
                'label' => __($copy['ordered']),
                'detail' => $order->created_at?->format('M j, Y H:i') ?? __($copy['not_available']),
                'bar' => 'bg-primary',
            ],
            [
                'label' => __($copy['setup']),
                'detail' => __($copy[$setupState]),
                'bar' => $setupBar,
            ],
            [
                'label' => __($copy['access_ready']),
                'detail' => $order->credentials_delivered_at?->format('M j, Y H:i') ?? __($copy['not_available']),
                'bar' => match ($accessState) {
                    'complete' => 'bg-primary',
                    'review' => 'bg-warning',
                    'stopped' => 'bg-danger',
                    default => 'bg-line',
                },
            ],
            [
                'label' => __($copy['expires']),
                'detail' => $order->expires_at?->format('M j, Y H:i') ?? __($copy['not_available']),
                'bar' => $expiresState === 'expired' ? 'bg-muted' : 'bg-line',
            ],
        ];
    }

    public function render(): View
    {
        $order = $this->order;

        if ($this->revealedCredential !== null) {
            $credential = $order->credentials->firstWhere('id', $this->revealedCredential['credential_id'] ?? null);

            if (! in_array($order->status, [ProxyOrderStatus::Active, ProxyOrderStatus::QuotaExhausted], true)
                || ! $credential instanceof ProxyCredential
                || ! $credential->isUsable()) {
                $this->revealedCredential = null;
            }
        }

        return view('livewire.proxies.proxy-order-show', [
            'copy' => (array) config('proxies.copy', []),
            'order' => $order,
            'progress' => $this->progressPresentation($order),
            'status' => $this->statusPresentation($order->status),
        ]);
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
