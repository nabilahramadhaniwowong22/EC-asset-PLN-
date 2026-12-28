<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\ActivityLog;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected array $beforeData = [];

    protected function beforeSave(): void
    {
        $this->beforeData = [
            'name' => $this->record->getOriginal('name'),
            'email' => $this->record->getOriginal('email'),
            'role' => $this->record->getOriginal('role'),
            'location_id' => $this->record->getOriginal('location_id'),
            'is_active' => $this->record->getOriginal('is_active'),
        ];
    }

    protected function afterSave(): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'subject_type' => 'user',
            'subject_id' => $this->record->id,
            'action' => 'update_user',
            'old_value' => $this->beforeData,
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
