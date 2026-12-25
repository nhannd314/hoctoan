<?php

namespace App\Filament\Resources\Lessons\Schemas;

use App\Filament\Resources\Units\RelationManagers\LessonsRelationManager;
use App\Models\Unit;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class LessonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('unit_id')
                    ->label('Chương')
                    ->relationship('unit', 'title', fn (Builder $query): Builder => $query->with('course'))
                    ->getOptionLabelFromRecordUsing(fn (Unit $record): string => "{$record->course->title} – {$record->title}")
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull()
                    ->hiddenOn(LessonsRelationManager::class),
                TextInput::make('title')
                    ->label('Tên bài học')
                    ->required()
                    ->maxLength(255),
                Toggle::make('is_published')
                    ->label('Đăng bài học')
                    ->inline(false),
                TextInput::make('standard_seconds')
                    ->label('Thời gian ôn tập chuẩn')
                    ->suffix('giây')
                    ->helperText('Làm nhanh hơn được cộng điểm, chậm hơn bị trừ điểm. Để trống thì không tính.')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(36000),
                RichEditor::make('content')
                    ->label('Nội dung')
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('lessons')
                    ->columnSpanFull(),
            ]);
    }
}
