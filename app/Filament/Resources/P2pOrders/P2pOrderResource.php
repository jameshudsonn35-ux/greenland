<?php

namespace App\Filament\Resources\P2pOrders;

use App\Enums\P2pOrderStatus;
use App\Models\Admin;
use App\Models\DisputeEvidence;
use App\Models\DisputeMessage;
use App\Models\P2pOrder;
use App\Services\P2p\P2pDisputeResolutionService;
use App\Support\P2p\P2pAmount;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class P2pOrderResource extends Resource
{
    protected static ?string $model = P2pOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->can('p2p-orders.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'asset',
            'buyer',
            'dispute.messages',
            'dispute.evidence',
            'fiatCurrency',
            'merchantUser',
            'network',
        ]);
    }

    public static function table(Table $table): Table
    {
        $statusOptions = collect(P2pOrderStatus::cases())
            ->mapWithKeys(fn (P2pOrderStatus $status): array => [$status->value => $status->label()])
            ->all();

        return $table
            ->columns([
                TextColumn::make('reference')
                    ->label(__('Reference'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof P2pOrderStatus
                        ? $state->label()
                        : P2pOrderStatus::from($state)->label()),
                TextColumn::make('buyer.email')
                    ->label(__('Buyer'))
                    ->searchable(),
                TextColumn::make('merchantUser.email')
                    ->label(__('Seller'))
                    ->searchable(),
                TextColumn::make('asset_symbol')
                    ->label(__('Asset')),
                TextColumn::make('quantity')
                    ->label(__('Crypto amount'))
                    ->formatStateUsing(fn ($state): string => P2pAmount::crypto((string) $state, 18))
                    ->suffix(fn (P2pOrder $record): string => ' '.$record->asset_symbol),
                TextColumn::make('fiat_amount')
                    ->label(__('Fiat amount'))
                    ->formatStateUsing(fn ($state, P2pOrder $record): string => $record->fiat_currency.' '.P2pAmount::fiat(
                        (string) $state,
                        (int) $record->fiatCurrency->decimal_places,
                    )),
                TextColumn::make('dispute.category')
                    ->label(__('Dispute'))
                    ->placeholder('—')
                    ->formatStateUsing(fn ($state): string => $state === null
                        ? '—'
                        : str((string) $state)->after('p2p_')->replace('_', ' ')->title()->toString()),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options($statusOptions),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(__('Inspect'))
                    ->modalHeading(__('Inspect P2P order and dispute'))
                    ->schema([
                        Section::make(__('Order details'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('reference'),
                                TextEntry::make('status')
                                    ->state(fn (P2pOrder $record): string => $record->status->label()),
                                TextEntry::make('buyer.email')->label(__('Buyer')),
                                TextEntry::make('merchantUser.email')->label(__('Seller')),
                                TextEntry::make('asset_symbol')->label(__('Asset')),
                                TextEntry::make('network.name')->label(__('Network')),
                                TextEntry::make('quantity')
                                    ->label(__('Crypto amount'))
                                    ->formatStateUsing(fn ($state, P2pOrder $record): string => P2pAmount::crypto(
                                        (string) $state,
                                        (int) $record->asset->decimals,
                                    ).' '.$record->asset_symbol),
                                TextEntry::make('fiat_amount')
                                    ->label(__('Fiat amount'))
                                    ->formatStateUsing(fn ($state, P2pOrder $record): string => $record->fiat_currency.' '.P2pAmount::fiat(
                                        (string) $state,
                                        (int) $record->fiatCurrency->decimal_places,
                                    )),
                                TextEntry::make('price')
                                    ->label(__('Price per asset'))
                                    ->formatStateUsing(fn ($state, P2pOrder $record): string => $record->fiat_currency.' '.P2pAmount::fiat(
                                        (string) $state,
                                        (int) $record->fiatCurrency->decimal_places,
                                    )),
                                TextEntry::make('receive_address')
                                    ->label(__('Buyer receiving address'))
                                    ->copyable()
                                    ->columnSpanFull(),
                                TextEntry::make('tx_hash')
                                    ->label(__('Seller transaction reference'))
                                    ->placeholder(__('Not submitted'))
                                    ->copyable()
                                    ->columnSpanFull(),
                            ]),
                        Section::make(__('Dispute review'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('dispute.category')
                                    ->label(__('Issue'))
                                    ->formatStateUsing(fn ($state): string => $state === null
                                        ? '—'
                                        : str((string) $state)->after('p2p_')->replace('_', ' ')->title()->toString()),
                                TextEntry::make('dispute.state')->label(__('Review status')),
                                TextEntry::make('dispute.description')
                                    ->label(__('Buyer or seller statement'))
                                    ->placeholder(__('No dispute statement'))
                                    ->columnSpanFull(),
                                TextEntry::make('dispute_messages')
                                    ->label(__('Messages and internal notes'))
                                    ->state(fn (P2pOrder $record): string => $record->dispute?->messages
                                        ->map(fn (DisputeMessage $message): string => sprintf(
                                            '[%s · %s] %s',
                                            $message->sender_type,
                                            $message->created_at?->format('Y-m-d H:i:s') ?? '',
                                            $message->body,
                                        ))
                                        ->implode("\n\n") ?: __('No messages'))
                                    ->columnSpanFull(),
                                TextEntry::make('dispute_evidence')
                                    ->label(__('Evidence file records'))
                                    ->state(fn (P2pOrder $record): string => $record->dispute?->evidence
                                        ->map(fn (DisputeEvidence $evidence): string => implode(' · ', [
                                            $evidence->mime,
                                            number_format((int) $evidence->size).' bytes',
                                            'SHA-256 '.$evidence->checksum,
                                        ]))
                                        ->implode("\n") ?: __('No evidence files submitted'))
                                    ->columnSpanFull(),
                                TextEntry::make('transfer_warning')
                                    ->label(__('Transfer verification'))
                                    ->state(__('Greenland has not independently verified the submitted blockchain transaction reference.'))
                                    ->columnSpanFull(),
                            ]),
                    ]),
                Action::make('resolve')
                    ->label(__('Resolve dispute'))
                    ->color('success')
                    ->modalHeading(__('Resolve P2P dispute'))
                    ->modalDescription(__('This action immediately settles the held wallet funds. Verify the dispute evidence and the exact crypto amount before submitting. There is no second approver.'))
                    ->modalSubmitActionLabel(__('Settle and close dispute'))
                    ->visible(fn (P2pOrder $record): bool => $record->status === P2pOrderStatus::Disputed)
                    ->authorize(fn (): bool => auth('admin')->user()?->can('p2p-orders.resolve') ?? false)
                    ->schema([
                        Section::make(__('Order settlement'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('reference')
                                    ->label(__('Order reference'))
                                    ->state(fn (P2pOrder $record): string => $record->reference),
                                TextEntry::make('fiat_total')
                                    ->label(__('Held total'))
                                    ->state(fn (P2pOrder $record): string => $record->fiat_currency.' '.P2pAmount::fiat(
                                        (string) $record->fiat_amount,
                                        (int) $record->fiatCurrency->decimal_places,
                                    )),
                                TextEntry::make('order_price')
                                    ->label(__('Fixed price'))
                                    ->state(fn (P2pOrder $record): string => $record->fiat_currency.' '.P2pAmount::fiat(
                                        (string) $record->price,
                                        (int) $record->fiatCurrency->decimal_places,
                                    ).' / '.$record->asset_symbol),
                                TextEntry::make('ordered_asset_amount')
                                    ->label(__('Original crypto amount'))
                                    ->state(fn (P2pOrder $record): string => P2pAmount::crypto(
                                        (string) $record->ad_snapshot['quantity'],
                                        (int) $record->asset->decimals,
                                    ).' '.$record->asset_symbol),
                                Select::make('decision')
                                    ->label(__('Outcome'))
                                    ->options([
                                        'full_refund' => __('Refund all held fiat to the buyer'),
                                        'release' => __('Release all held fiat to the seller'),
                                        'partial_refund' => __('Split held fiat between buyer and seller'),
                                    ])
                                    ->default('full_refund')
                                    ->required()
                                    ->live(),
                                TextInput::make('refund_amount')
                                    ->label(__('Fiat refunded to buyer'))
                                    ->inputMode('decimal')
                                    ->maxLength(40)
                                    ->helperText(__('The seller receives the remaining held amount. The released crypto quantity must match the order price and asset precision.'))
                                    ->visible(fn (Get $get): bool => $get('decision') === 'partial_refund')
                                    ->required(fn (Get $get): bool => $get('decision') === 'partial_refund'),
                                Textarea::make('reason')
                                    ->label(__('Resolution reason'))
                                    ->required()
                                    ->maxLength(5000)
                                    ->columnSpanFull(),
                                Textarea::make('evidence_summary')
                                    ->label(__('Evidence reviewed (optional)'))
                                    ->maxLength(5000)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->action(function (P2pOrder $record, array $data, P2pDisputeResolutionService $service): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        $service->resolve(
                            $admin,
                            (int) $record->getKey(),
                            (string) $data['decision'],
                            (string) ($data['refund_amount'] ?? '0'),
                            (string) $data['reason'],
                            isset($data['evidence_summary']) ? (string) $data['evidence_summary'] : null,
                        );
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageP2pOrders::route('/'),
        ];
    }
}
