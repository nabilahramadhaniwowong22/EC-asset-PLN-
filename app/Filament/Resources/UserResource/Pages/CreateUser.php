<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\ActivityLog;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'subject_type' => 'user',
            'subject_id' => $this->record->id,
            'action' => 'create_user',
            'old_value' => null,
            'new_value' => [
                'name' => $this->record->name,
                'email' => $this->record->email,
                'role' => $this->record->role,
                'location_id' => $this->record->location_id,
                'is_active' => $this->record->is_active,
            ],
        ]);
    }
}
