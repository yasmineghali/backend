<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Filament\Actions\TranslateFromFrench;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Links are not translated: each language has its own page URLs.
                Actions::make([
                    TranslateFromFrench::make(['category', 'title', 'description', 'image_alt']),
                ])->key('translate')->columnSpanFull(),
                Tabs::make('Content')
                    ->columnSpanFull()
                    ->tabs([
                        self::languageTab('Français', 'fr', required: true),
                        self::languageTab('English', 'en'),
                        self::languageTab('Deutsch', 'de'),
                    ]),
                Section::make('Image')
                    ->schema([
                        FileUpload::make('image')
                            ->image()
                            // No SVG: it can carry scripts.
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->disk('public')
                            ->directory('projects')
                            ->visibility('public')
                            ->imageEditor()
                            ->maxSize(4096),
                    ]),
                Section::make('Publication')
                    ->schema([
                        Toggle::make('is_published')
                            ->label('Published')
                            ->helperText('Only published projects appear on the website. Change the order by dragging rows in the list.')
                            ->default(true),
                    ]),
            ]);
    }

    private static function languageTab(string $label, string $locale, bool $required = false): Tab
    {
        return Tab::make($label)->schema([
            TextInput::make("category_{$locale}")
                ->label('Category')
                ->maxLength(100),
            TextInput::make("title_{$locale}")
                ->label('Title')
                ->required($required)
                ->maxLength(255),
            Textarea::make("description_{$locale}")
                ->label('Description')
                ->required($required)
                ->rows(4)
                ->maxLength(1000),
            TextInput::make("image_alt_{$locale}")
                ->label('Image description (alt text)')
                ->maxLength(255),
            TextInput::make("link_{$locale}")
                ->label('Link (optional)')
                ->maxLength(500)
                // Only site paths or web addresses, never javascript: or similar.
                ->regex('~^(/(?!/)|https?://)[^\s\\\\]*$~i')
                ->helperText('A page of the site (/solutions-phares/) or a full https:// address.'),
        ]);
    }
}
