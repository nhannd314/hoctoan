<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\Grade;
use App\Enums\UserRole;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')
                    ->label('Ảnh')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('name')
                    ->label('Họ tên')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Vai trò')
                    ->badge()
                    ->color(fn (UserRole $state): string => $state === UserRole::Admin ? 'primary' : 'gray'),
                TextColumn::make('grade')
                    ->label('Khối lớp')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('parent_name')
                    ->label('Phụ huynh')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Số điện thoại')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('role')
                    ->label('Vai trò')
                    ->options(UserRole::class),
                SelectFilter::make('grade')
                    ->label('Khối lớp')
                    ->options(Grade::class),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
