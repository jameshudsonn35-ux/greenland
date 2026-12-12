<?php

namespace App\Http\Controllers\Wallet;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\QuoteWithdrawalRequest;
use App\Http\Requests\Wallet\RemovePayoutAccountRequest;
use App\Http\Requests\Wallet\StorePayoutAccountRequest;
use App\Http\Requests\Wallet\StoreWithdrawalRequest;
use App\Models\User;
use App\Services\Withdrawals\PayoutAccountService;
use App\Services\Withdrawals\WithdrawalCatalog;
use App\Services\Withdrawals\WithdrawalException;
use App\Services\Withdrawals\WithdrawalOptions;
use App\Services\Withdrawals\WithdrawalQuoter;
use App\Services\Withdrawals\WithdrawalService;
use App\Support\Marketplace\JsonColumn;
use App\Support\Ui\Toast;
use App\Support\Withdrawals\WithdrawalPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

final class WithdrawalController extends Controller
{
    private const IN_PROGRESS = ['requested', 'pending_review', 'approved', 'reserved', 'queued', 'submitted', 'pending_provider', 'reconciliation_required'];

    public function index(Request $request, WithdrawalCatalog $catalog, WithdrawalOptions $options): View
    {
        $user = $this->user($request);
        $businessWorkspace = $this->businessWorkspace($request);
        $open = $catalog->open();
        $data = $open ? $options->forUser($user, $businessWorkspace) : ['currencies' => [], 'accounts' => [], 'countries' => [], 'banks' => [], 'channels' => []];

        $config = [
            'accounts' => array_map(fn (array $a) => [
                'id' => $a['id'], 'usable' => $a['usable'], 'currency' => $a['currency'], 'is_default' => $a['is_default'], 'urls' => $a['urls'],
            ], $data['accounts']),
            'currencies' => $data['currencies'],
            'countries' => $data['countries'],
            'banks' => $data['banks'],
            'channels' => $data['channels'],
            'defaultCountry' => strtoupper((string) setting('site.default_country', 'NG')),
            'userName' => (string) $user->name,
            'csrf' => csrf_token(),
            'urls' => [
                'quote' => route($this->routeName($request, 'quote')),
                'store' => route($this->routeName($request, 'store')),
                'accountStore' => route($this->routeName($request, 'accounts.store')),
            ],
            't' => [
                'timeout' => __('This is taking longer than expected. Check your connection and try again.'),
                'submitTimeout' => __('We could not confirm your request. Check Withdrawal history before trying again. Pressing Request again is safe and will not create a second withdrawal.'),
                'network' => __('We could not reach the server. Check your connection and try again.'),
                'generic' => __('Something went wrong. Please try again.'),
                'session' => __('Your session expired. Refresh the page and try again.'),
                'free' => __('Free'),
            ],
        ];

        return view('wallet.withdraw.index', [
            'open' => $open,
            'sandbox' => setting_bool('payments.sandbox_mode', true),
            'currencies' => $data['currencies'],
            'accounts' => $data['accounts'],
            'config' => $config,
            'coolingHours' => max(0, (int) setting('withdrawals.new_account_cooling_off_hours', 24)),
            'recent' => DB::table('withdrawals')->where('user_id', $user->getKey())->latest('id')->limit(5)->get(),
            'businessWorkspace' => $businessWorkspace,
        ]);
    }

    public function quote(QuoteWithdrawalRequest $request, WithdrawalQuoter $quoter): JsonResponse
    {
        $data = $request->validated();

        try {
            $quote = $quoter->quote($this->user($request), (int) $data['account_id'], $data['amount']);
        } catch (WithdrawalException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['quote' => $quote->toArray()]);
    }

    public function store(StoreWithdrawalRequest $request, WithdrawalService $service): JsonResponse
    {
        $data = $request->validated();

        try {
            $withdrawal = $service->request($this->user($request), (int) $data['account_id'], $data['amount'], $data['password'], $data['client_key'], $request->ip());
        } catch (WithdrawalException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Toast::success(__('Withdrawal requested.'));

        return response()->json([
            'redirect' => route($this->routeName($request, 'show'), ['withdrawal' => $withdrawal->uuid]),
            'uuid' => $withdrawal->uuid,
            'status' => $withdrawal->status,
        ]);
    }

    public function history(Request $request): View
    {
        $filter = in_array($request->query('status'), ['all', 'completed', 'pending', 'failed'], true) ? (string) $request->query('status') : 'all';

        $withdrawals = DB::table('withdrawals')->where('user_id', $this->user($request)->getKey())
            ->when($filter === 'completed', fn ($q) => $q->where('status', 'paid'))
            ->when($filter === 'pending', fn ($q) => $q->whereIn('status', self::IN_PROGRESS))
            ->when($filter === 'failed', fn ($q) => $q->whereIn('status', ['rejected', 'failed', 'canceled', 'reversed']))
            ->latest('id')->simplePaginate(15)->withQueryString();

        return view('wallet.withdraw.history', [
            'withdrawals' => $withdrawals,
            'filter' => $filter,
            'businessWorkspace' => $this->businessWorkspace($request),
        ]);
    }

    public function show(Request $request, string $withdrawal): View
    {
        $w = DB::table('withdrawals')->where('uuid', $withdrawal)->where('user_id', $this->user($request)->getKey())->first();

        abort_if($w === null, 404);   // someone else's withdrawal looks exactly like one that does not exist

        return view('wallet.withdraw.show', [
            'w' => $w,
            'snapshot' => JsonColumn::decode($w->destination_snapshot),
            'steps' => WithdrawalPresenter::steps((string) $w->status),
            'canCancel' => $w->status === 'pending_review',
            'walletUrl' => $this->walletUrl($request),
            'businessWorkspace' => $this->businessWorkspace($request),
        ]);
    }

    public function cancel(Request $request, string $withdrawal, WithdrawalService $service): RedirectResponse
    {
        try {
            $service->cancel($this->user($request), $withdrawal);
            Toast::success(__('Withdrawal canceled. The money is back in your wallet.'));
        } catch (WithdrawalException $e) {
            Toast::error($e->getMessage());
        }

        return redirect()->route($this->routeName($request, 'show'), ['withdrawal' => $withdrawal]);
    }

    public function addAccount(StorePayoutAccountRequest $request, PayoutAccountService $service): JsonResponse
    {
        try {
            $service->add($this->user($request), $request->safe()->except('password'), (string) $request->input('password'), $request->ip(), $request->userAgent());
        } catch (WithdrawalException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Toast::success(__('Payout account added. We will verify it before you can withdraw to it.'));

        return response()->json(['reload' => true]);
    }

    public function setDefault(Request $request, int $account, PayoutAccountService $service): JsonResponse
    {
        try {
            $service->setDefault($this->user($request), $account, $request->ip());
        } catch (WithdrawalException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Toast::success(__('Default payout account updated.'));

        return response()->json(['reload' => true]);
    }

    public function removeAccount(RemovePayoutAccountRequest $request, int $account, PayoutAccountService $service): JsonResponse
    {
        try {
            $service->remove($this->user($request), $account, (string) $request->input('password'), $request->ip(), $request->userAgent());
        } catch (WithdrawalException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Toast::success(__('Payout account removed.'));

        return response()->json(['reload' => true]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function walletUrl(Request $request): ?string
    {
        if ($this->businessWorkspace($request) && Route::has('seller.wallet')) {
            return route('seller.wallet');
        }

        foreach (['wallet.overview', 'wallet.index', 'wallet'] as $name) {
            if (Route::has($name)) {
                return route($name);
            }
        }

        return null;
    }

    private function businessWorkspace(Request $request): bool
    {
        return $request->routeIs('seller.payouts.*');
    }

    private function routeName(Request $request, string $suffix): string
    {
        return ($this->businessWorkspace($request) ? 'seller.payouts.' : 'wallet.withdraw.').$suffix;
    }
}
