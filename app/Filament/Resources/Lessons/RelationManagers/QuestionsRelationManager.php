<?php

namespace App\Filament\Resources\Lessons\RelationManagers;

use App\Enums\QuestionType;
use App\Filament\Resources\Lessons\Actions\ImportQuestionsAction;
use App\Filament\Resources\Lessons\Schemas\QuestionForm;
use App\Models\Question;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static ?string $title = 'Câu hỏi ôn tập';

    protected static ?string $modelLabel = 'câu hỏi';

    protected static ?string $pluralModelLabel = 'câu hỏi';

    public function form(Schema $schema): Schema
    {
        return QuestionForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (Question $record): string => Str::limit($record->summary(), 60))
            ->columns([
                TextColumn::make('position')
                    ->label('Thứ tự'),
                TextColumn::make('content')
                    ->label('Câu hỏi')
                    ->formatStateUsing(fn (Question $record): string => $record->summary())
                    ->searchable()
                    ->wrap(),
                ImageColumn::make('content_images')
                    ->label('Hình câu hỏi')
                    ->state(fn (Question $record): array => array_map(url(...), $record->contentImageUrls()))
                    ->imageHeight(64)
                    ->extraImgAttributes(['style' => 'width: auto; object-fit: contain; background: white']),
                ImageColumn::make('option_images')
                    ->label('Hình lựa chọn')
                    ->state(fn (Question $record): array => array_map(url(...), $record->optionImageUrls()))
                    ->imageHeight(48)
                    ->extraImgAttributes(['style' => 'width: auto; object-fit: contain; background: white'])
                    ->wrap(),
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge(),
                TextColumn::make('correct_answers')
                    ->label('Đáp án đúng')
                    ->state(fn (Question $record): string => implode(' | ', $record->correctAnswers()))
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Loại câu hỏi')
                    ->options(QuestionType::class),
            ])
            ->reorderable('position')
            ->headerActions([
                ImportQuestionsAction::make(),
                CreateAction::make()
                    ->slideOver(),
            ])
            ->recordActions([
                EditAction::make()
                    ->slideOver(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
