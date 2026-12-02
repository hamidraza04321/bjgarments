<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

/**
 * Form pieces shared by products, categories and collections.
 */
class CatalogFields
{
    /** Name field that fills the slug while the slug is still untouched. */
    public static function name(string $placeholder = ''): TextInput
    {
        return TextInput::make('name')
            ->required()
            ->maxLength(255)
            ->placeholder($placeholder)
            ->live(onBlur: true)
            ->afterStateUpdated(function (string $operation, ?string $state, ?string $old, Get $get, Set $set): void {
                $slug = $get('slug');

                if ($operation === 'create' || blank($slug) || $slug === Str::slug((string) $old)) {
                    $set('slug', Str::slug((string) $state));
                }
            });
    }

    public static function slug(string $urlPrefix): TextInput
    {
        return TextInput::make('slug')
            ->label('URL')
            ->prefix(rtrim($urlPrefix, '/').'/')
            ->maxLength(255)
            ->alphaDash()
            ->helperText('Filled in from the name. Change only if needed.');
    }

    public static function seoSection(): Section
    {
        return Section::make('Search engine (SEO)')
            ->description('How this page shows up on Google. Leave empty to use the name and description.')
            ->icon('heroicon-o-magnifying-glass')
            ->collapsible()
            ->collapsed()
            ->schema([
                TextInput::make('meta_title')
                    ->label('Page title')
                    ->maxLength(70)
                    ->helperText('Best under 60 characters.'),
                Textarea::make('meta_description')
                    ->label('Description')
                    ->rows(3)
                    ->maxLength(500)
                    ->helperText('Best under 160 characters.'),
            ]);
    }
}
