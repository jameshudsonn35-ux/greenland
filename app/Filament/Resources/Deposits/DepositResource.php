<?php

namespace App\Filament\Resources\Deposits;

use App\Filament\Resources\Deposits\Pages\ManageDeposits;
use App\Models\Admin;
use App\Models\Deposit;
use App\Services\Deposits\DepositSettlement;
use App\Support\Deposits\DepositPresenter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class DepositResource extends Resource
{
    protected static ?string $model = Deposit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'Deposits';

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->can('deposits.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['paymentGateway', 'user']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('provider_reference')
                    ->label(__('Reference'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => DepositPresenter::label((string) $state)),
                TextColumn::make('user.email')
                    ->label(__('Customer'))
                    ->searchable(),
                TextColumn::make('paymentGateway.name')
                    ->label(__('Payment method')),
                TextColumn::make('requested_amount')
                    ->label(__('Deposit amount'))
                    ->formatStateUsing(fn ($state, Deposit $record): string => DepositPresenter::money(
                        $state,
                        (string) $record->currency_code,
                    )),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'created' => __('Starting'),
                    'awaiting_payment' => __('Awaiting payment'),
                    'pending_verification' => __('Verifying'),
                    'under_review' => __('Under review'),
                    'confirmed' => __('Completed'),
                    'failed' => __('Failed'),
                    'expired' => __('Expired'),
                    'refunded' => __('Refunded'),
                    'reversed' => __('Reversed'),
                ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(__('Inspect'))
                    ->schema([
                        Section::make(__('Deposit details'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('provider_reference')->label(__('Reference'))->copyable(),
                                TextEntry::make('status')
                                    ->state(fn (Deposit $record): string => DepositPresenter::label((string) $record->status)),
                                TextEntry::make('user.name')->label(__('Customer')),
                                TextEntry::make('user.email')->label(__('Email')),
                                TextEntry::make('paymentGateway.name')->label(__('Payment method')),
                                TextEntry::make('currency_code')->label(__('Payment currency')),
                                TextEntry::make('requested_amount')
                                    ->label(__('Deposit amount'))
                                    ->formatStateUsing(fn ($state, Deposit $record): string => DepositPresenter::money(
                                        $state,
                                        (string) $record->currency_code,
                                    )),
                                TextEntry::make('fee_amount')
                                    ->label(__('Fee'))
                                    ->formatStateUsing(fn ($state, Deposit $record): string => DepositPresenter::money(
                                        $state,
                                        (string) $record->currency_code,
                                    )),
                                TextEntry::make('wallet_credit')
                                    ->label(__('Wallet credit'))
                                    ->state(fn (Deposit $record): string => DepositPresenter::walletCredit($record)),
                                TextEntry::make('manual_transfer.proof_sha256')
                                    ->label(__('Proof SHA-256'))
                                    ->placeholder('—')
                                    ->copyable()
                                    ->columnSpanFull(),
                            ]),
                    ]),
                Action::make('downloadProof')
                    ->label(__('Download proof'))
                    ->visible(fn (Deposit $record): bool => self::hasManualProof($record))
                    ->authorize(fn (): bool => auth('admin')->user()?->can('deposits.view') ?? false)
                    ->url(fn (Deposit $record): string => route('admin.deposits.proof', ['deposit' => $record->uuid]), shouldOpenInNewTab: true),
                Action::make('approveManual')
                    ->label(__('Approve and credit'))
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Deposit $record): bool => self::hasManualProof($record) && $record->status === 'under_review')
                    ->authorize(fn (): bool => auth('admin')->user()?->can('deposits.confirm-manual') ?? false)
                    ->schema([
                        Textarea::make('note')
                            ->label(__('Review note (optional)'))
                            ->maxLength(1000),
                    ])
                    ->action(function (Deposit $record, array $data, DepositSettlement $settlement): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        $settlement->approveManual(
                            $admin,
                            (int) $record->getKey(),
                            isset($data['note']) ? (string) $data['note'] : null,
                        );
                    }),
                Action::make('rejectManual')
                    ->label(__('Reject transfer'))
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Deposit $record): bool => self::hasManualProof($record) && $record->status === 'under_review')
                    ->authorize(fn (): bool => auth('admin')->user()?->can('deposits.reject') ?? false)
                    ->schema([
                        Textarea::make('note')
                            ->label(__('Reason for rejection'))
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Deposit $record, array $data, DepositSettlement $settlement): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        $settlement->rejectManual($admin, (int) $record->getKey(), (string) $data['note']);
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDeposits::route('/'),
        ];
    }

    private static function hasManualProof(Deposit $deposit): bool
    {
        return $deposit->paymentGateway?->driver === 'manual'
            && is_string(data_get($deposit->metadata, 'manual_transfer.proof_path'));
    }
}
