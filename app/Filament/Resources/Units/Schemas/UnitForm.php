<?php

namespace App\Filament\Resources\Units\Schemas;

use App\Filament\Resources\Courses\RelationManagers\UnitsRelationManager;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('course_id')
                    ->label('Khoá học')
                    ->relationship('course', 'title')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->hiddenOn(UnitsRelationManager::class),
                TextInput::make('title')
                    ->label('Tên chương')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Mô tả')
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }
}
