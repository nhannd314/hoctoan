<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Grade;
use App\Enums\UserRole;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Họ tên')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255)
                    ->unique(),
                TextInput::make('password')
                    ->label('Mật khẩu')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->minLength(6)
                    ->maxLength(72)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Để trống nếu không đổi mật khẩu.' : null),
                Select::make('role')
                    ->label('Vai trò')
                    ->options(UserRole::class)
                    ->default(UserRole::User)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->disabled(fn (?User $record): bool => $record?->is(Filament::auth()->user()) ?? false),
                TextInput::make('phone')
                    ->label('Số điện thoại')
                    ->tel()
                    ->required()
                    ->maxLength(20)
                    ->mutateStateForValidationUsing(fn (?string $state): ?string => $state === null ? null : User::normalizePhone($state))
                    ->unique(),
                TextInput::make('parent_name')
                    ->label('Tên phụ huynh')
                    ->maxLength(255),
                Select::make('grade')
                    ->label('Khối lớp')
                    ->options(Grade::class),
                FileUpload::make('avatar')
                    ->label('Ảnh đại diện')
                    ->avatar()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->disk('public')
                    ->directory('avatars'),
            ]);
    }
}
