<?php

namespace App\Http\Controllers\Wallet;

use App\Enums\WalletAccountType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\QuoteDepositRequest;
use App\Http\Requests\Wallet\StoreDepositRequest;
use App\Models\Admin;
use App\Models\Deposit;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\Deposits\DepositCatalog;
use App\Services\Deposits\DepositException;
use App\Services\Deposits\DepositGatewayException;
use App\Services\Deposits\DepositGatewayManager;
use App\Services\Deposits\DepositFxQuoteService;
use App\Services\Deposits\DepositQuoter;
use App\Services\Deposits\DepositSettlement;
use App\Services\Deposits\DepositService;
use App\Services\Deposits\DepositVerifier;
use App\Services\Deposits\Adapters\BraintreeDepositGateway;
use App\Support\Deposits\DepositPresenter;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\UploadedFile;

final class DepositController extends Controller
{
    public function index(Request $request, DepositCatalog $catalog): View
    {
        $user = $this->user($request);
        $gateways = $catalog->options($user);

        foreach ($gateways as $i => $gateway) {
            foreach ($gateway['currencies'] as $j => $currency) {
                $gateways[$i]['currencies'][$j]['quick'] = $this->quick($currency['min'], $currency['max']);
            }
        }

        $codes = collect($gateways)->pluck('currencies')->flatten(1)->pluck('code')->unique()->values()->all();
        $requested = strtoupper((string) $request->query('currency', ''));
        $preferred = strtoupper((string) $user->display_currency);
        $default = in_array($requested, $codes, true) ? $requested : (in_array($preferred, $codes, true) ? $preferred : ($codes[0] ?? ''));
        $homeCurrency = strtoupper((string) Setting::get('currency.accounting', 'USD'));

        $balances = WalletAccount::query()
            ->where('owner_type', $user->getMorphClass())->where('owner_id', $user->getKey())
            ->where('type', WalletAccountType::UserAvailable->value)
            ->where('currency_code', $homeCurrency)
            ->pluck('ledger_balance', 'currency_code')
            ->mapWithKeys(fn($v, $c) => [strtoupper((string) $c) => DepositPresenter::money($v, (string) $c)])
            ->all();

        $config = [
            'home' => $homeCurrency,
            'gateways' => $gateways,
            'codes' => $codes,
            'defaultCurrency' => $default,
            'balances' => $balances,
            'csrf' => csrf_token(),
            'urls' => ['quote' => route('wallet.deposit.quote'), 'store' => route('wallet.deposit.store')],
            't' => [
                'conversion' => __('The rate updates while you are here. Your :currency wallet credit is locked when you start payment.', ['currency' => $homeCurrency]),
                'timeout' => __('This is taking longer than expected. Check your connection and try again.'),
                'payTimeout' => __('We could not confirm the payment request. You have not been charged. Press Pay again to retry safely.'),
                'network' => __('We could not reach the server. Check your connection and try again.'),
                'generic' => __('Something went wrong. Please try again.'),
                'session' => __('Your session expired. Refresh the page and try again.'),
                'noFee' => __('No fee'),
            ],
        ];

        return view('wallet.deposit.index', [
            'open' => $catalog->open(),
            'gateways' => $gateways,
            'config' => $config,
            'sandbox' => setting_bool('payments.sandbox_mode', true),
            'recent' => Deposit::query()->where('user_id', $user->getKey())
                ->with(['paymentGateway:id,name', 'fxQuote'])->latest('id')->limit(5)->get(),
        ]);
    }

    public function quote(
        QuoteDepositRequest $request,
        DepositQuoter $quoter,
        DepositFxQuoteService $fxQuotes,
    ): JsonResponse
    {
        $data = $request->validated();
        $user = $this->user($request);

        try {
            $quote = $quoter->quote($user, (int) $data['gateway_id'], $data['currency'], $data['amount']);
            $fxQuote = $fxQuotes->create($user, $quote);
        } catch (DepositException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['quote' => array_merge($quote->toArray(), ['fx_quote_uuid' => $fxQuote->quote_uuid])]);
    }

    public function store(StoreDepositRequest $request, DepositService $service): JsonResponse
    {
        $data = $request->validated();

        try {
            $deposit = $service->start(
                $this->user($request),
                (int) $data['gateway_id'],
                $data['currency'],
                $data['amount'],
                $data['client_key'],
                $request->ip(),
                $data['fx_quote_uuid'],
            );
        } catch (DepositException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $url = $deposit->status === 'awaiting_payment' ? ($deposit->metadata['checkout_url'] ?? null) : null;

        return response()->json([
            'redirect' => is_string($url) && str_starts_with($url, 'https://') ? $url : route('wallet.deposit.show', ['deposit' => $deposit->uuid]),
            'uuid' => $deposit->uuid,
            'status' => $deposit->status,
        ]);
    }

    public function history(Request $request): View
    {
        $filter = in_array($request->query('status'), ['all', 'completed', 'pending', 'failed'], true) ? (string) $request->query('status') : 'all';

        $deposits = Deposit::query()
            ->where('user_id', $this->user($request)->getKey())
            ->with(['paymentGateway:id,name', 'fxQuote'])
            ->when($filter === 'completed', fn($q) => $q->where('status', 'confirmed'))
            ->when($filter === 'pending', fn($q) => $q->whereIn('status', ['created', 'awaiting_payment', 'pending_verification', 'under_review']))
            ->when($filter === 'failed', fn($q) => $q->whereIn('status', ['failed', 'expired']))
            ->latest('id')->simplePaginate(15)->withQueryString();

        return view('wallet.deposit.history', ['deposits' => $deposits, 'filter' => $filter]);
    }

    public function show(
        Request $request,
        string $deposit,
        DepositVerifier $verifier,
        DepositGatewayManager $manager,
    ): View
    {
        // Coming back from the gateway: ask the gateway itself. The browser redirect is never proof of payment.
        $model = $verifier->verifyIfDue($this->owned($request, $deposit), 'return');
        $model->loadMissing(['paymentGateway.providerAccount', 'fxQuote']);
        $url = $model->metadata['checkout_url'] ?? null;
        $payable = $model->status === 'awaiting_payment' && is_string($url) && str_starts_with($url, 'https://')
            && $model->expires_at !== null && $model->expires_at->isFuture();
        $manualProofPath = data_get($model->metadata, 'manual_transfer.proof_path');
        $manualTransfer = $model->paymentGateway?->driver === 'manual';
        $braintreeClientToken = null;
        $braintreeError = null;

        if ($model->paymentGateway?->driver === 'braintree' && $model->status === 'awaiting_payment'
            && $model->expires_at !== null && $model->expires_at->isFuture()) {
            try {
                $adapter = $manager->adapter($model->paymentGateway);
                $braintreeClientToken = $adapter instanceof BraintreeDepositGateway
                    ? $adapter->clientToken((string) $model->currency_code)
                    : null;
            } catch (DepositGatewayException $exception) {
                Log::notice('deposit: Braintree hosted fields unavailable', [
                    'deposit' => $model->uuid,
                    'kind' => $exception->kind,
                ]);
                $braintreeError = __('Card payments are temporarily unavailable. Please try again later.');
            }
        }

        return view('wallet.deposit.show', [
            'deposit' => $model,
            'present' => [
                'label' => DepositPresenter::label($model->status),
                'tone' => DepositPresenter::tone($model->status),
                'message' => DepositPresenter::message($model->status),
                'icon' => DepositPresenter::icon($model->status),
                'final' => DepositPresenter::isFinal($model->status),
            ],
            'checkoutUrl' => $payable ? $url : null,
            'manualTransfer' => $manualTransfer ? [
                'instructions' => (string) $model->paymentGateway?->instructions,
                'canUploadProof' => $model->status === 'awaiting_payment'
                    && $this->isManualProofGateway($model)
                    && ! is_string($manualProofPath),
                'proofSubmitted' => is_string($manualProofPath),
            ] : null,
            'braintreeClientToken' => $braintreeClientToken,
            'braintreeError' => $braintreeError,
            'statusUrl' => route('wallet.deposit.status', ['deposit' => $model->uuid]),
            'walletUrl' => $this->walletUrl(),
        ]);
    }

    public function chargeBraintree(
        Request $request,
        string $deposit,
        DepositGatewayManager $manager,
        DepositVerifier $verifier,
    ): JsonResponse
    {
        $data = $request->validate([
            'nonce' => ['required', 'string', 'min:10', 'max:4096'],
        ]);
        $model = $this->owned($request, $deposit);
        $model->loadMissing(['paymentGateway.providerAccount']);

        abort_unless(
            $model->paymentGateway?->driver === 'braintree'
                && $model->status === 'awaiting_payment'
                && $model->expires_at !== null
                && $model->expires_at->isFuture(),
            409,
        );

        try {
            $adapter = $manager->adapter($model->paymentGateway);

            if (! $adapter instanceof BraintreeDepositGateway) {
                abort(404);
            }

            $transactionId = $adapter->charge((string) $data['nonce'], $model);
            $metadata = (array) $model->metadata;
            $metadata['provider_tx_id'] = $transactionId;
            $model->forceFill(['status' => 'pending_verification', 'metadata' => $metadata])->save();
        } catch (DepositGatewayException $exception) {
            if ($exception->kind === DepositGatewayException::AMBIGUOUS) {
                $model->forceFill(['status' => 'pending_verification'])->save();
                $model = $verifier->verifyIfDue($model, 'return');

                return response()->json([
                    'status' => $model->status,
                    'message' => __('We are confirming your card payment. This page will update when we have a result.'),
                ], 202);
            }

            Log::notice('deposit: Braintree card charge rejected', [
                'deposit' => $model->uuid,
                'kind' => $exception->kind,
            ]);

            return response()->json([
                'message' => $exception->kind === DepositGatewayException::REJECTED
                    ? __('The card payment could not be completed. Check your card details or try another card.')
                    : __('Card payments are temporarily unavailable. Please try again later.'),
            ], $exception->kind === DepositGatewayException::REJECTED ? 422 : 503);
        }

        $model = $verifier->verifyIfDue($model, 'return');

        return response()->json([
            'status' => $model->status,
            'message' => $model->status === 'confirmed'
                ? __('Your payment was confirmed.')
                : __('We are confirming your card payment. This page will update when we have a result.'),
        ], $model->status === 'confirmed' || $model->status === 'failed' ? 200 : 202);
    }

    public function submitManualProof(Request $request, string $deposit): RedirectResponse
    {
        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $model = $this->owned($request, $deposit);
        $model->loadMissing('paymentGateway');
        abort_unless(
            $this->isManualProofGateway($model)
                && $model->status === 'awaiting_payment'
                && ! is_string(data_get($model->metadata, 'manual_transfer.proof_path')),
            409,
        );

        $proof = $request->file('proof');
        abort_unless($proof instanceof UploadedFile, 422);

        $path = $proof->store('deposit-proofs/'.$model->uuid, 'local');

        if (! is_string($path)) {
            throw new RuntimeException('The manual deposit proof could not be stored.');
        }

        $saved = false;

        try {
            $submitted = DB::transaction(function () use ($model, $path, $proof): bool {
                $locked = Deposit::query()
                    ->where('uuid', $model->uuid)
                    ->where('user_id', $model->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $locked->loadMissing('paymentGateway');

                if (! $this->isManualProofGateway($locked)
                    || $locked->status !== 'awaiting_payment'
                    || is_string(data_get($locked->metadata, 'manual_transfer.proof_path'))) {
                    return false;
                }

                $realPath = $proof->getRealPath();
                $checksum = is_string($realPath) ? hash_file('sha256', $realPath) : false;

                if (! is_string($checksum)) {
                    throw new RuntimeException('The manual deposit proof could not be verified.');
                }

                $metadata = (array) $locked->metadata;
                $metadata['manual_transfer'] = [
                    'proof_path' => $path,
                    'proof_mime' => (string) $proof->getMimeType(),
                    'proof_extension' => (string) $proof->guessExtension(),
                    'proof_size' => (int) $proof->getSize(),
                    'proof_sha256' => $checksum,
                    'submitted_at' => now()->toIso8601String(),
                ];
                $locked->forceFill(['status' => 'under_review', 'metadata' => $metadata])->save();

                return true;
            });

            $saved = $submitted;
        } finally {
            if (! $saved) {
                Storage::disk('local')->delete($path);
            }
        }

        abort_unless($submitted, 409);

        return redirect()
            ->route('wallet.deposit.show', ['deposit' => $model->uuid])
            ->with('status', __('Your transfer proof was submitted for review.'));
    }

    public function downloadManualProof(Request $request, string $deposit): StreamedResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->can('deposits.view'), 403);

        $model = Deposit::query()->where('uuid', $deposit)->firstOrFail();
        $proof = (array) data_get($model->metadata, 'manual_transfer', []);
        $path = $proof['proof_path'] ?? null;
        $prefix = 'deposit-proofs/'.$model->uuid.'/';

        abort_unless(
            $model->paymentGateway?->driver === 'manual'
                && is_string($path)
                && str_starts_with($path, $prefix)
                && Storage::disk('local')->exists($path),
            404,
        );

        $extension = in_array($proof['proof_extension'] ?? null, ['jpg', 'jpeg', 'png', 'pdf'], true)
            ? $proof['proof_extension']
            : 'bin';

        return Storage::disk('local')->download(
            $path,
            'deposit-proof-'.Str::afterLast($model->uuid, '-').'.'.$extension,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }

    public function status(Request $request, string $deposit, DepositVerifier $verifier): JsonResponse
    {
        $model = $verifier->verifyIfDue($this->owned($request, $deposit), 'poll');

        return response()->json(['status' => $model->status, 'final' => DepositPresenter::isFinal($model->status)]);
    }

    /** Someone else's deposit looks exactly like one that does not exist. */
    private function owned(Request $request, string $uuid): Deposit
    {
        return Deposit::query()->where('uuid', $uuid)->where('user_id', $this->user($request)->getKey())->firstOrFail();
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function isManualProofGateway(Deposit $deposit): bool
    {
        return $deposit->paymentGateway?->driver === 'manual'
            && $deposit->paymentGateway->requires_proof
            && $deposit->paymentGateway->deposit_needs_approval;
    }

    private function walletUrl(): ?string
    {
        foreach (['wallet.overview', 'wallet.index', 'wallet'] as $name) {
            if (Route::has($name)) {
                return route($name);
            }
        }

        return null;
    }

    /** @return list<string> whole-unit shortcuts based on the minimum, never above the maximum */
    private function quick(?string $min, ?string $max): array
    {
        $base = BigDecimal::of($min ?? '10');
        $base = $base->isZero() ? BigDecimal::of('10') : $base;
        $out = [];

        foreach ([1, 5, 10, 25, 50] as $multiplier) {
            $value = $base->multipliedBy($multiplier)->toScale(0, RoundingMode::Up);

            if ($max !== null && $value->isGreaterThan($max)) {
                break;
            }

            $out[] = (string) $value;
        }

        return array_values(array_unique($out));
    }
}