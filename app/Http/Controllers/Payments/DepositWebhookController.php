<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentGateway;
use App\Services\Deposits\DepositGatewayException;
use App\Services\Deposits\DepositGatewayManager;
use App\Services\Deposits\DepositVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class DepositWebhookController extends Controller
{
    public function __invoke(Request $request, string $slug, DepositGatewayManager $manager, DepositVerifier $verifier): JsonResponse
    {
        $gateway = PaymentGateway::query()->with(['provider', 'providerAccount'])->where('slug', $slug)->first();

        if ($gateway === null || $gateway->provider_id === null) {
            return response()->json(['ok' => false], 404);
        }

        $raw = $request->getContent();
        $headers = collect($request->headers->all())->map(fn ($v) => (string) ($v[0] ?? ''))->all();

        try {
            $event = $manager->adapter($gateway)->parseWebhook($raw, $headers);
        } catch (DepositGatewayException $e) {
            Log::warning('deposit webhook rejected', ['gateway' => $slug, 'kind' => $e->kind]);

            return response()->json(['ok' => false], $e->kind === DepositGatewayException::SIGNATURE ? 401 : 503);
        }

        foreach ([$event, ...$event->batch] as $webhookEvent) {
            if ($this->processEvent($gateway, $webhookEvent, $raw, $verifier)) {
                return response()->json(['ok' => false], 500);
            }
        }

        return response()->json(['ok' => true]);
    }

    private function processEvent(PaymentGateway $gateway, \App\Services\Deposits\Data\WebhookEvent $event, string $raw, DepositVerifier $verifier): bool
    {
        DB::table('payment_webhook_events')->insertOrIgnore([
            'provider_id' => $gateway->provider_id, 'external_event_id' => $event->eventId, 'event_type' => mb_substr($event->type, 0, 120),
            'signature_valid' => true, 'received_at' => now(), 'processing_state' => 'received', 'attempts' => 0,
            'payload_hash' => hash('sha256', $raw),
            'payload_redacted' => json_encode(['event' => $event->type, 'reference' => $event->reference], JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $row = DB::table('payment_webhook_events')->where('provider_id', $gateway->provider_id)->where('external_event_id', $event->eventId)->first();

        if ($row === null || in_array($row->processing_state, ['processed', 'ignored'], true)) {
            return false;
        }

        $claimed = DB::table('payment_webhook_events')->where('id', $row->id)
            ->where(fn ($q) => $q->whereIn('processing_state', ['received', 'failed'])->orWhere('updated_at', '<', now()->subMinute()))
            ->update(['processing_state' => 'processing', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]);

        if ($claimed === 0) {
            return false;
        }

        $depositQuery = Deposit::query()
            ->where('provider_id', $gateway->provider_id)
            ->where('payment_gateway_id', $gateway->getKey());
        $deposit = $event->reference === null
            ? null
            : $depositQuery->where('provider_reference', $event->reference)->first();

        if ($deposit === null && $event->providerTxId !== null) {
            $deposit = Deposit::query()->where('provider_id', $gateway->provider_id)
                ->where('payment_gateway_id', $gateway->getKey())
                ->where('metadata->provider_tx_id', $event->providerTxId)
                ->first();
        }

        if ($deposit === null) {
            DB::table('payment_webhook_events')->where('id', $row->id)->update([
                'processing_state' => 'ignored', 'processed_at' => now(), 'error_code' => $event->reference === null ? 'not_a_payment_event' : 'unknown_reference', 'updated_at' => now(),
            ]);

            return false;
        }

        try {
            $verifier->verifyWebhook($deposit, $event);
        } catch (Throwable $e) {
            report($e);
            DB::table('payment_webhook_events')->where('id', $row->id)->update(['processing_state' => 'failed', 'error_code' => 'processing_error', 'updated_at' => now()]);

            return true;
        }

        DB::table('payment_webhook_events')->where('id', $row->id)->update(['processing_state' => 'processed', 'processed_at' => now(), 'updated_at' => now()]);

        return false;
    }
}