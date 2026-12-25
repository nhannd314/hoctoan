<?php

namespace App\Filament\Resources\Courses\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Ảnh bìa')
                    ->disk('public'),
                TextColumn::make('title')
                    ->label('Tên khoá học')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('units_count')
                    ->label('Số chương')
                    ->counts('units'),
                TextColumn::make('lessons_count')
                    ->label('Số bài học')
                    ->counts('lessons'),
                IconColumn::make('is_published')
                    ->label('Đã đăng')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Đã đăng'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription('Toàn bộ chương và bài học trong các khoá học đã chọn cũng sẽ bị xoá.'),
                ]),
            ]);
    }
}
