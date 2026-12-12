<?php

namespace App\Filament\Resources\PageSections\Schemas;

use App\Filament\Resources\Concerns\JsonTextarea;
use App\Models\Page;
use App\Models\PageSection;
use App\Support\Cms\PageSectionRenderer;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageSectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('page_id')
                    ->relationship('page', 'title')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->disabled(fn (?PageSection $record): bool => $record !== null),
                Select::make('key')
                    ->options(function (Get $get): array {
                        $page = Page::query()->find($get('page_id'));
                        $keys = PageSectionRenderer::availableKeys($page?->template ?? 'default');

                        return collect($keys)
                            ->mapWithKeys(fn (string $key): array => [$key => Str::headline($key)])
                            ->all();
                    })
                    ->required(),
                TextInput::make('title'),
                Textarea::make('subtitle')
                    ->columnSpanFull(),
                TextInput::make('image'),
                JsonTextarea::make('data', 'Section data'),
                TextInput::make('layout')
                    ->required()
                    ->default('default'),
                TextInput::make('background'),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                Repeater::make('items')
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->schema([
                        TextInput::make('title'),
                        Textarea::make('subtitle')
                            ->columnSpanFull(),
                        Select::make('media_type')
                            ->options([
                                'none' => 'None',
                                'image' => 'Image',
                                'icon' => 'Icon',
                                'glyph' => 'Glyph',
                            ]),
                        TextInput::make('image'),
                        TextInput::make('icon'),
                        TextInput::make('glyph'),
                        TextInput::make('color'),
                        JsonTextarea::make('data', 'Item data'),
                        Toggle::make('is_active')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                    ])
                    ->collapsible()
                    ->reorderable()
                    ->columnSpanFull(),
            ]);
    }
}
