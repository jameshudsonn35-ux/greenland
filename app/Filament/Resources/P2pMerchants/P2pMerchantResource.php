<?php

namespace App\Filament\Resources\P2pMerchants;

use App\Enums\P2pMerchantStatus;
use App\Models\Admin;
use App\Models\P2pMerchant;
use App\Services\P2p\P2pMerchantManagementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class P2pMerchantResource extends Resource
{
    protected static ?string $model = P2pMerchant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->can('p2p-merchants.view') ?? false;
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
        return parent::getEloquentQuery()->with(['reviewer', 'user']);
    }

    public static function table(Table $table): Table
    {
        $statusOptions = collect(P2pMerchantStatus::cases())
            ->mapWithKeys(fn (P2pMerchantStatus $status): array => [$status->value => $status->label()])
            ->all();

        return $table
            ->columns([
                TextColumn::make('display_name')
                    ->label(__('Merchant name'))
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label(__('Account name'))
                    ->searchable(),
                TextColumn::make('user.email')
                    ->label(__('Email'))
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof P2pMerchantStatus
                        ? $state->label()
                        : P2pMerchantStatus::from($state)->label()),
                TextColumn::make('terms_accepted_at')
                    ->label(__('Terms accepted'))
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('reviewer.name')
                    ->label(__('Last reviewed by'))
                    ->placeholder('—'),
                TextColumn::make('reviewed_at')
                    ->label(__('Last reviewed'))
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('review_note')
                    ->label(__('Latest review note'))
                    ->limit(60)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options($statusOptions),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('Approve'))
                    ->color('success')
                    ->visible(fn (P2pMerchant $record): bool => $record->status === P2pMerchantStatus::Pending)
                    ->authorize(fn (): bool => auth('admin')->user()?->can('p2p-merchants.approve') ?? false)
                    ->schema([
                        Textarea::make('review_note')
                            ->label(__('Review note (optional)'))
                            ->maxLength(300),
                    ])
                    ->action(function (P2pMerchant $record, array $data, P2pMerchantManagementService $service): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        $service->approve($admin, (int) $record->getKey(), $data['review_note'] ?? null);
                    }),
                Action::make('reject')
                    ->label(__('Reject'))
                    ->color('danger')
                    ->visible(fn (P2pMerchant $record): bool => $record->status === P2pMerchantStatus::Pending)
                    ->authorize(fn (): bool => auth('admin')->user()?->can('p2p-merchants.approve') ?? false)
                    ->schema([
                        Textarea::make('review_note')
                            ->label(__('Reason for rejection'))
                            ->required()
                            ->maxLength(300),
                    ])
                    ->action(function (P2pMerchant $record, array $data, P2pMerchantManagementService $service): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        $service->reject($admin, (int) $record->getKey(), (string) $data['review_note']);
                    }),
                Action::make('suspend')
                    ->label(__('Suspend'))
                    ->color('danger')
                    ->visible(fn (P2pMerchant $record): bool => $record->status === P2pMerchantStatus::Approved)
                    ->authorize(fn (): bool => auth('admin')->user()?->can('p2p-merchants.suspend') ?? false)
                    ->schema([
                        Textarea::make('review_note')
                            ->label(__('Reason for suspension'))
                            ->required()
                            ->maxLength(300),
                    ])
                    ->action(function (P2pMerchant $record, array $data, P2pMerchantManagementService $service): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        $service->suspend($admin, (int) $record->getKey(), (string) $data['review_note']);
                    }),
                Action::make('restore')
                    ->label(__('Restore'))
                    ->color('success')
                    ->visible(fn (P2pMerchant $record): bool => $record->status === P2pMerchantStatus::Suspended)
                    ->authorize(fn (): bool => auth('admin')->user()?->can('p2p-merchants.approve') ?? false)
                    ->schema([
                        Textarea::make('review_note')
                            ->label(__('Restoration note (optional)'))
                            ->maxLength(300),
                    ])
                    ->action(function (P2pMerchant $record, array $data, P2pMerchantManagementService $service): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        $service->restore($admin, (int) $record->getKey(), $data['review_note'] ?? null);
                    }),
                Action::make('reopenReview')
                    ->label(__('Reopen review'))
                    ->visible(fn (P2pMerchant $record): bool => $record->status === P2pMerchantStatus::Rejected)
                    ->authorize(fn (): bool => auth('admin')->user()?->can('p2p-merchants.approve') ?? false)
                    ->schema([
                        Textarea::make('review_note')
                            ->label(__('Reason for reopening'))
                            ->required()
                            ->maxLength(300),
                    ])
                    ->action(function (P2pMerchant $record, array $data, P2pMerchantManagementService $service): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        $service->reopenReview($admin, (int) $record->getKey(), (string) $data['review_note']);
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageP2pMerchants::route('/'),
        ];
    }
}
