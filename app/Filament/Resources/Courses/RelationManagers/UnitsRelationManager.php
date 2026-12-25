<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Resources\Units\Schemas\UnitForm;
use App\Filament\Resources\Units\Tables\UnitsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';

    protected static ?string $title = 'Các chương';

    protected static ?string $modelLabel = 'chương';

    protected static ?string $pluralModelLabel = 'chương';

    public function form(Schema $schema): Schema
    {
        return UnitForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return UnitsTable::configure($table)
            ->recordTitleAttribute('title')
            ->reorderable('position')
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
