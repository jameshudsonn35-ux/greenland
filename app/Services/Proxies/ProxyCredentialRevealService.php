<?php

namespace App\Services\Proxies;

use App\Enums\ProxyEventSource;
use App\Enums\ProxyEventType;
use App\Enums\ProxyOrderStatus;
use App\Exceptions\ProxyCredentialAccessDeniedException;
use App\Models\Admin;
use App\Models\ProxyCredential;
use App\Models\ProxyOrder;
use App\Models\ProxyOrderEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The only way to read a customer proxy login. Every reveal is counted on the credential and audited
 * as a credentials_revealed event. Customers see only their own orders; staff need the
 * "proxies.reveal-credentials" permission AND a written reason (denied until that permission is defined).
 */
final class ProxyCredentialRevealService
{
    /** @return array<string, mixed> protocol, host, port, label, username, password, hints */
    public function revealForOwner(ProxyCredential $credential, User $user): array
    {
        $order = ProxyOrder::query()->findOrFail($credential->proxy_order_id);

        if ($order->user_id !== $user->getKey()) {
            throw ProxyCredentialAccessDeniedException::notOwner();
        }

        return $this->reveal($credential, ProxyEventSource::User, 'user', (int) $user->getKey(), null);
    }

    /** @return array<string, mixed> */
    public function revealForAdmin(ProxyCredential $credential, Admin $admin, string $reason): array
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A written reason is required to reveal customer credentials.');
        }

        if (! Gate::forUser($admin)->allows('proxies.reveal-credentials')) {
            throw ProxyCredentialAccessDeniedException::notPermitted();
        }

        return $this->reveal($credential, ProxyEventSource::Admin, 'admin', (int) $admin->getKey(), Str::limit($reason, 500, ''));
    }

    /** @return array<string, mixed> */
    private function reveal(ProxyCredential $credential, ProxyEventSource $source, string $actorType, int $actorId, ?string $reason): array
    {
        return DB::transaction(function () use ($credential, $source, $actorType, $actorId, $reason): array {
            $locked = ProxyCredential::query()->lockForUpdate()->findOrFail($credential->getKey());
            $order = ProxyOrder::query()->findOrFail($locked->proxy_order_id);

            if (! in_array($order->status, [ProxyOrderStatus::Active, ProxyOrderStatus::QuotaExhausted], true)) {
                throw ProxyCredentialAccessDeniedException::orderNotUsable();
            }

            if (! $locked->isUsable()) {
                throw ProxyCredentialAccessDeniedException::credentialNotUsable();
            }

            $locked->recordReveal();

            ProxyOrderEvent::record($order, ProxyEventType::CredentialsRevealed, [
                'source' => $source,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'reason_code' => $reason !== null ? 'staff_reveal' : 'owner_reveal',
                'metadata' => array_filter([
                    'credential_id' => $locked->getKey(),
                    'reveal_count' => $locked->reveal_count,
                    'reason' => $reason,
                ], fn ($value) => $value !== null),
            ]);

            return [
                'protocol' => $locked->protocol->value,
                'host' => $locked->host,
                'port' => $locked->port,
                'label' => $locked->label,
                ...$locked->credentials,
            ];
        });
    }
}