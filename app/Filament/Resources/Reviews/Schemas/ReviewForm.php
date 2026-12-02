<?php

namespace App\Filament\Resources\Reviews\Schemas;

use App\Models\Review;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Review')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('author')
                            ->label('Author')
                            ->helperText('As shown on Google, e.g. "Marc D."')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('author_title')
                            ->label('Company / role (optional)')
                            ->maxLength(150),
                        Select::make('rating')
                            ->label('Rating')
                            ->options([5 => '★★★★★ (5)', 4 => '★★★★ (4)', 3 => '★★★ (3)', 2 => '★★ (2)', 1 => '★ (1)'])
                            ->default(5)
                            ->required()
                            ->in([1, 2, 3, 4, 5]),
                        DatePicker::make('reviewed_at')
                            ->label('Review date'),
                        Select::make('source')
                            ->options(Review::SOURCES)
                            ->default('google')
                            ->required()
                            ->in(array_keys(Review::SOURCES)),
                        TextInput::make('source_url')
                            ->label('Link to the original review (optional)')
                            ->maxLength(500)
                            // Only web addresses, never javascript: or similar.
                            ->regex('~^https?://[^\s\\\\]+$~i'),
                    ]),
                Tabs::make('Text')
                    ->columnSpanFull()
                    ->tabs([
                        self::languageTab('Français', 'fr', required: true),
                        self::languageTab('English', 'en'),
                        self::languageTab('Deutsch', 'de'),
                    ]),
                Section::make('Publication')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('is_published')
                            ->label('Published')
                            ->helperText('Only published reviews appear on the website. Change the order by dragging rows in the list.')
                            ->default(true),
                    ]),
            ]);
    }

    private static function languageTab(string $label, string $locale, bool $required = false): Tab
    {
        return Tab::make($label)->schema([
            Textarea::make("text_{$locale}")
                ->label('Review text')
                ->helperText($required
                    ? 'Paste the review as written. You may shorten it, but do not change its meaning.'
                    : 'Optional. If empty, the French text is shown.')
                ->required($required)
                ->rows(5)
                ->maxLength(2000),
        ]);
    }
}
