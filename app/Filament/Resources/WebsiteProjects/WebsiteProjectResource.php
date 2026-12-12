<?php

namespace App\Filament\Resources\WebsiteProjects;

use App\Enums\WebsiteProjectEventActorType;
use App\Enums\WebsiteProjectKind;
use App\Enums\WebsiteProjectStatus;
use App\Filament\Resources\WebsiteProjects\Pages\ManageWebsiteProjects;
use App\Models\Admin;
use App\Models\WebsiteProject;
use App\Services\Websites\WebsiteDeliverableService;
use App\Services\Websites\WebsiteQuotationService;
use App\Support\Marketplace\MoneyFormatter;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WebsiteProjectResource extends Resource
{
    protected static ?string $model = WebsiteProject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Website projects';

    protected static ?string $modelLabel = 'website project';

    public static function canViewAny(): bool
    {
        $admin = auth('admin')->user();

        return $admin instanceof Admin
            && ($admin->can('website-projects.view') || $admin->can('website-projects.view-assigned'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $admin = auth('admin')->user();

        if (! $admin instanceof Admin) {
            return $query->whereRaw('1 = 0');
        }

        if ($admin->can('website-projects.view')) {
            return $query->with(['user', 'assignedAdmin']);
        }

        return $query->where('assigned_admin_id', $admin->getKey())->with(['user', 'assignedAdmin']);
    }

    public static function table(Table $table): Table
    {
        $statuses = collect(WebsiteProjectStatus::cases())
            ->mapWithKeys(fn (WebsiteProjectStatus $status): array => [$status->value => $status->label()])
            ->all();

        return $table
            ->columns([
                TextColumn::make('reference')->label(__('Reference'))->searchable()->copyable(),
                TextColumn::make('name')->label(__('Project'))->searchable()->limit(36),
                TextColumn::make('user.email')->label(__('Customer'))->searchable(),
                TextColumn::make('kind')->badge()->formatStateUsing(fn ($state): string => $state->label()),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state): string => $state->label()),
                TextColumn::make('currency_code')->label(__('Currency')),
                TextColumn::make('assignedAdmin.name')->label(__('Assigned to'))->placeholder(__('Unassigned')),
                TextColumn::make('submitted_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options($statuses),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(__('Review brief'))
                    ->schema([
                        Section::make(__('Customer brief'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('user.email')->label(__('Customer')),
                                TextEntry::make('reference')->copyable(),
                                TextEntry::make('name')->label(__('Project')),
                                TextEntry::make('website_type')->label(__('Website type')),
                                TextEntry::make('description')->label(__('Brief'))->columnSpanFull(),
                                TextEntry::make('expected_pages')->label(__('Expected pages'))->placeholder('—'),
                                TextEntry::make('preferred_colors')->label(__('Preferred style'))->placeholder('—'),
                                TextEntry::make('reference_urls')
                                    ->label(__('Reference URLs'))
                                    ->state(fn (WebsiteProject $record): string => implode("\n", $record->reference_urls ?? []))
                                    ->columnSpanFull(),
                                TextEntry::make('budget')
                                    ->label(__('Indicative budget'))
                                    ->state(function (WebsiteProject $record): string {
                                        $decimals = MoneyFormatter::currency($record->currency_code)->decimals;
                                        $minimum = $record->budget_min_minor === null
                                            ? null
                                            : MoneyFormatter::format(
                                                BigDecimal::of((string) $record->budget_min_minor)->withPointMovedLeft($decimals),
                                                $record->currency_code,
                                            );
                                        $maximum = $record->budget_max_minor === null
                                            ? null
                                            : MoneyFormatter::format(
                                                BigDecimal::of((string) $record->budget_max_minor)->withPointMovedLeft($decimals),
                                                $record->currency_code,
                                            );

                                        return collect([$minimum, $maximum])->filter()->implode(' – ') ?: '—';
                                    })
                                    ->columnSpanFull(),
                                TextEntry::make('customer_notes')->label(__('Additional notes'))->placeholder('—')->columnSpanFull(),
                            ]),
                    ]),
                Action::make('startReview')
                    ->label(__('Start review'))
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->visible(fn (WebsiteProject $record): bool => $record->kind === WebsiteProjectKind::Custom
                        && $record->status === WebsiteProjectStatus::Submitted)
                    ->authorize(fn (): bool => auth('admin')->user()?->can('website-projects.update') ?? false)
                    ->action(function (WebsiteProject $record): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        DB::transaction(function () use ($admin, $record): void {
                            $project = WebsiteProject::query()->lockForUpdate()->findOrFail($record->getKey());
                            if ($project->status !== WebsiteProjectStatus::Submitted) {
                                throw ValidationException::withMessages([
                                    'project' => __('This request has already entered review.'),
                                ]);
                            }

                            $project->forceFill([
                                'status' => WebsiteProjectStatus::UnderReview,
                                'assigned_admin_id' => $project->assigned_admin_id ?? $admin->getKey(),
                                'last_activity_at' => now(),
                            ])->save();
                            $project->events()->create([
                                'actor_admin_id' => $admin->getKey(),
                                'actor_type' => WebsiteProjectEventActorType::Admin,
                                'type' => 'custom_website_review_started',
                                'message' => __('Our team has started reviewing your website brief.'),
                                'is_customer_visible' => true,
                                'created_at' => now(),
                            ]);
                        });
                    }),
                Action::make('sendQuotation')
                    ->label(__('Send quotation'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('primary')
                    ->visible(fn (WebsiteProject $record): bool => $record->kind === WebsiteProjectKind::Custom
                        && in_array($record->status, [
                            WebsiteProjectStatus::Submitted,
                            WebsiteProjectStatus::UnderReview,
                            WebsiteProjectStatus::NeedsInformation,
                            WebsiteProjectStatus::QuotationPreparation,
                            WebsiteProjectStatus::QuoteSent,
                        ], true))
                    ->authorize(fn (): bool => auth('admin')->user()?->can('website-quotations.send') ?? false)
                    ->schema([
                        Textarea::make('scope')->label(__('Quoted scope'))->required()->minLength(20)->maxLength(10000),
                        Textarea::make('deliverables')->label(__('Deliverables'))->rows(4)->helperText(__('One deliverable per line.'))->required()->maxLength(5000),
                        TextInput::make('development_price')->label(__('Development price'))->numeric()->required()->minValue(0.01)->maxValue(99999999),
                        TextInput::make('additional_price')->label(__('Additional charges'))->numeric()->default('0')->minValue(0)->maxValue(99999999),
                        TextInput::make('discount_price')->label(__('Discount'))->numeric()->default('0')->minValue(0)->maxValue(99999999),
                        TextInput::make('delivery_days')->label(__('Delivery estimate (days)'))->integer()->required()->minValue(1)->maxValue(365),
                        TextInput::make('revision_limit')->label(__('Included revisions'))->integer()->required()->minValue(0)->maxValue(20),
                        Textarea::make('support_terms')->label(__('Support terms'))->rows(2)->maxLength(2000),
                        Textarea::make('payment_terms')->label(__('Payment terms'))->rows(2)->maxLength(2000),
                        Textarea::make('customer_note')->label(__('Note to customer'))->rows(2)->maxLength(2000),
                    ])
                    ->action(function (WebsiteProject $record, array $data): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        app(WebsiteQuotationService::class)->send($admin, $record, $data);
                        Notification::make()
                            ->title(__('Quotation sent to customer'))
                            ->success()
                            ->send();
                    }),
                Action::make('deliverPackage')
                    ->label(__('Deliver website package'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->visible(fn (WebsiteProject $record): bool => $record->kind === WebsiteProjectKind::Custom
                        && in_array($record->status, [
                            WebsiteProjectStatus::Paid,
                            WebsiteProjectStatus::InDevelopment,
                            WebsiteProjectStatus::InternalTesting,
                            WebsiteProjectStatus::CustomerReview,
                            WebsiteProjectStatus::RevisionRequested,
                        ], true))
                    ->authorize(fn (): bool => (auth('admin')->user()?->can('website-projects.deliver') ?? false)
                        && (auth('admin')->user()?->can('website-project-deliverables.upload') ?? false))
                    ->schema([
                        TextInput::make('title')->label(__('Delivery title'))->required()->maxLength(160),
                        Textarea::make('description')->label(__('Delivery notes'))->rows(3)->maxLength(3000),
                        FileUpload::make('file')
                            ->label(__('Website package or delivery document'))
                            ->disk('local')
                            ->directory(fn (WebsiteProject $record): string => 'website-projects/'.$record->reference.'/deliverables')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/pdf'])
                            ->maxSize(200000)
                            ->required(),
                    ])
                    ->action(function (WebsiteProject $record, array $data): void {
                        $admin = auth('admin')->user();
                        abort_unless($admin instanceof Admin, 403);

                        app(WebsiteDeliverableService::class)->deliver($admin, $record, $data);
                        Notification::make()
                            ->title(__('Website package delivered to customer'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageWebsiteProjects::route('/'),
        ];
    }
}
