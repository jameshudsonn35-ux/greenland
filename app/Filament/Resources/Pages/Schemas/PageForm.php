<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Resources\Concerns\JsonTextarea;
use App\Models\Page;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->required()
                    ->alphaDash()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('subtitle'),
                FileUpload::make('image')
                    ->image(),
                Select::make('type')
                    ->required()
                    ->options([
                        'static' => 'Static',
                        'dynamic' => 'Dynamic',
                    ])
                    ->default('dynamic'),
                Select::make('template')
                    ->required()
                    ->options([
                        'default' => 'Default',
                        'home' => 'Home',
                        'business' => 'Business',
                        'crypto-p2p' => 'Crypto P2P',
                        'safety' => 'Safety',
                        'services' => 'Services',
                        'service-category' => 'Service category',
                    ])
                    ->default('default')
                    ->disabled(fn (?Page $record): bool => $record?->sections()->exists() ?? false),
                JsonTextarea::make('content', 'Page content'),
                Repeater::make('sections_id')
                    ->label('Section order')
                    ->schema([
                        Select::make('section_id')
                            ->label('Section')
                            ->options(fn (?Page $record): array => $record?->sections()->pluck('key', 'id')->all() ?? [])
                            ->required()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                    ])
                    ->formatStateUsing(fn (?array $state): array => collect($state ?? [])
                        ->map(fn (int|string $id): array => ['section_id' => (int) $id])
                        ->values()
                        ->all())
                    ->dehydrateStateUsing(fn (array $state): array => collect($state)
                        ->pluck('section_id')
                        ->map(fn (int|string $id): int => (int) $id)
                        ->values()
                        ->all())
                    ->reorderable()
                    ->columnSpanFull(),
                TextInput::make('meta_title'),
                Textarea::make('meta_description')
                    ->columnSpanFull(),
                FileUpload::make('og_image')
                    ->image(),
                TextInput::make('canonical_url')
                    ->url(),
                JsonTextarea::make('meta_keywords', 'Meta keywords'),
                Toggle::make('no_index')
                    ->required(),
                Toggle::make('show_in_navigation')
                    ->required(),
                Toggle::make('show_in_footer')
                    ->required(),
                TextInput::make('nav_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('is_published')
                    ->default(false)
                    ->disabled(fn (): bool => ! (auth('admin')->user()?->can('pages.publish') ?? false))
                    ->dehydrated(fn (): bool => auth('admin')->user()?->can('pages.publish') ?? false),
                DateTimePicker::make('published_at')
                    ->disabled(fn (): bool => ! (auth('admin')->user()?->can('pages.publish') ?? false))
                    ->dehydrated(fn (): bool => auth('admin')->user()?->can('pages.publish') ?? false),
            ]);
    }
}
