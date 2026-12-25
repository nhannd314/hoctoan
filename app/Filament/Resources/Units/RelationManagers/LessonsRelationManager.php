<?php

namespace App\Filament\Resources\Units\RelationManagers;

use App\Filament\Resources\Lessons\Schemas\LessonForm;
use App\Filament\Resources\Lessons\Tables\LessonsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class LessonsRelationManager extends RelationManager
{
    protected static string $relationship = 'lessons';

    protected static ?string $title = 'Các bài học';

    protected static ?string $modelLabel = 'bài học';

    protected static ?string $pluralModelLabel = 'bài học';

    public function form(Schema $schema): Schema
    {
        return LessonForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return LessonsTable::configure($table)
            ->recordTitleAttribute('title')
            ->reorderable('position')
            ->headerActions([
                CreateAction::make()
                    ->slideOver(),
            ]);
    }
}
