<?php

namespace App\Filament\Resources\Lessons\Tables;

use App\Filament\Resources\Lessons\LessonResource;
use App\Filament\Resources\Units\RelationManagers\LessonsRelationManager;
use App\Models\Lesson;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LessonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('position')
                    ->label('Thứ tự'),
                TextColumn::make('title')
                    ->label('Tên bài học')
                    ->searchable(),
                TextColumn::make('unit.title')
                    ->label('Chương')
                    ->hiddenOn(LessonsRelationManager::class),
                TextColumn::make('unit.course.title')
                    ->label('Khoá học')
                    ->hiddenOn(LessonsRelationManager::class),
                TextColumn::make('questions_count')
                    ->label('Số câu hỏi')
                    ->counts('questions'),
                IconColumn::make('is_published')
                    ->label('Đã đăng')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('unit_id')->orderBy('position'))
            ->filters([
                SelectFilter::make('course')
                    ->label('Khoá học')
                    ->relationship('unit.course', 'title')
                    ->searchable()
                    ->preload()
                    ->hiddenOn(LessonsRelationManager::class),
                TernaryFilter::make('is_published')
                    ->label('Đã đăng'),
            ])
            ->recordActions([
                EditAction::make()
                    ->url(fn (Lesson $record): string => LessonResource::getUrl('edit', ['record' => $record])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
