<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Assign the role explicitly because it is not mass assignable. It is absent when admins edit themselves.
     *
     * @param  User  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): User
    {
        $record->fill(Arr::except($data, 'role'));

        if (isset($data['role'])) {
            $record->role = $data['role'];
        }

        $record->save();

        return $record;
    }

    /**
     * Keep admins logged in after they change their own password.
     */
    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->getRecord();

        if ($user->wasChanged('password') && $user->is(Filament::auth()->user())) {
            session()->put('password_hash_'.Filament::getAuthGuard(), $user->getAuthPassword());
        }

        $this->data['password'] = null;
    }
}
