<?php

namespace App\Filament\Resources\Reviews\Tables;

use App\Models\Review;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('author')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Review $record) => $record->author_title),
                TextColumn::make('rating')
                    ->formatStateUsing(fn (int $state) => str_repeat('★', $state).str_repeat('☆', 5 - $state))
                    ->color('warning'),
                TextColumn::make('text_fr')
                    ->label('Review')
                    ->limit(70)
                    ->searchable(),
                TextColumn::make('source')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Review::SOURCES[$state] ?? $state),
                TextColumn::make('reviewed_at')
                    ->label('Date')
                    ->date('d.m.Y')
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean(),
                IconColumn::make('text_en')
                    ->label('EN')
                    ->boolean()
                    ->state(fn (Review $record) => filled($record->text_en)),
                IconColumn::make('text_de')
                    ->label('DE')
                    ->boolean()
                    ->state(fn (Review $record) => filled($record->text_de)),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('Published'),
                SelectFilter::make('source')->options(Review::SOURCES),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
