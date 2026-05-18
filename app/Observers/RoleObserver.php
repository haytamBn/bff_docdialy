<?php

namespace App\Observers;

use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class RoleObserver
{
    public function updated(Role $role): void
    {
        if ($role->isDirty('isDoctor')) {
            if ($role->isDoctor) {
                $users_id = $role->users->pluck('id')->toArray();
                addVaccinationsToUsers($users_id);
                Log::info('u: RoleObserver updated method called is doctor true.');
            } else {
                $users_id = $role->users->pluck('id')->toArray();
                removeVaccinationsToUsers($users_id);
                Log::info('u: RoleObserver updated method called is doctor false.');
            }
        }
    }

    public function deleted(Role $role): void
    {
        $users_id = $role->users->pluck('id')->toArray();
        removeVaccinationsToUsers($users_id);
        Log::info('d: RoleObserver deleted method called.');
    }
}
