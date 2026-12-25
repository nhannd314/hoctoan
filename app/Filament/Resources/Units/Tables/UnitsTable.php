<?php

namespace App\Filament\Resources\Units\Tables;

use App\Filament\Resources\Courses\RelationManagers\UnitsRelationManager;
use App\Filament\Resources\Units\UnitResource;
use App\Models\Unit;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('position')
                    ->label('Thứ tự'),
                TextColumn::make('title')
                    ->label('Tên chương')
                    ->searchable(),
                TextColumn::make('course.title')
                    ->label('Khoá học')
                    ->hiddenOn(UnitsRelationManager::class),
                TextColumn::make('lessons_count')
                    ->label('Số bài học')
                    ->counts('lessons'),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('course_id')->orderBy('position'))
            ->filters([
                SelectFilter::make('course')
                    ->label('Khoá học')
                    ->relationship('course', 'title')
                    ->searchable()
                    ->preload()
                    ->hiddenOn(UnitsRelationManager::class),
            ])
            ->recordActions([
                EditAction::make()
                    ->url(fn (Unit $record): string => UnitResource::getUrl('edit', ['record' => $record])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription('Toàn bộ bài học trong các chương đã chọn cũng sẽ bị xoá.'),
                ]),
            ]);
    }
}
