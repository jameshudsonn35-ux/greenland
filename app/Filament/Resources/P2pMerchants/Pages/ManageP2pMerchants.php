<?php

namespace App\Filament\Resources\P2pMerchants\Pages;

use App\Filament\Resources\P2pMerchants\P2pMerchantResource;
use App\Models\Admin;
use App\Models\P2pMerchant;
use App\Models\User;
use App\Services\P2p\P2pMerchantManagementService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;

class ManageP2pMerchants extends ManageRecords
{
    protected static string $resource = P2pMerchantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addMerchantForReview')
                ->label(__('Add merchant for review'))
                ->schema([
                    Select::make('user_id')
                        ->label(__('Verified user'))
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => User::query()
                            ->whereNotNull('email_verified_at')
                            ->whereNotIn('id', P2pMerchant::query()->select('user_id'))
                            ->where(fn (Builder $query) => $query
                                ->where('name', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%'))
                            ->orderBy('name')
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn (User $user): array => [
                                $user->getKey() => $user->name.' ('.$user->email.')',
                            ])
                            ->all())
                        ->getOptionLabelUsing(function ($value): ?string {
                            $user = User::query()
                                ->whereKey($value)
                                ->whereNotNull('email_verified_at')
                                ->first();

                            return $user === null ? null : $user->name.' ('.$user->email.')';
                        })
                        ->required(),
                    TextInput::make('display_name')
                        ->label(__('Merchant display name'))
                        ->required()
                        ->maxLength(60),
                    DateTimePicker::make('terms_accepted_at')
                        ->label(__('Verified terms acceptance time'))
                        ->helperText(__('Enter when the user actually accepted the P2P merchant terms. This creates a pending record; it does not approve trading.'))
                        ->required()
                        ->seconds(false)
                        ->native(false)
                        ->maxDate(now()),
                ])
                ->authorize(fn (): bool => auth('admin')->user()?->can('p2p-merchants.approve') ?? false)
                ->action(function (array $data, P2pMerchantManagementService $service): void {
                    $admin = auth('admin')->user();
                    abort_unless($admin instanceof Admin, 403);

                    $service->createPending(
                        $admin,
                        (int) $data['user_id'],
                        (string) $data['display_name'],
                        Carbon::parse($data['terms_accepted_at']),
                    );
                }),
        ];
    }
}
