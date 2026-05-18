<?php

use App\Models\Central\CentralVaccination;
use App\User;
use App\Vaccination;
use Illuminate\Database\Seeder;

class SyncCentralVaccinationToTenantVaccinationTableSeeder extends Seeder
{
    public function run(): void
    {
        // php artisan tenants:seed --class=SyncCentralVaccinationToTenantVaccinationTableSeeder

        $central_vaccinations = CentralVaccination::all();

        User::chunk(50, function ($users) use ($central_vaccinations) {
            foreach ($users as $user) {
                if (!$user->isDoctor) {
                    continue;
                }
                foreach ($central_vaccinations as $central) {
                    Vaccination::updateOrCreate(
                        [
                            'vaccination_parent_id' => $central->id,
                            'user_id' => $user->id,
                        ],
                        [
                            'name' => $central->name,
                            'manufacturer' => $central->manufacturer ?? null,
                            'description' => $central->description ?? null,
                            'threshold' => $central->threshold ?? 0,
                            'margin' => $central->margin ?? 0,
                            'age_years' => $central->age_years ?? 0,
                            'age_days' => $central->age_days ?? 0,
                            'age_months' => $central->age_months ?? 0,
                            'gender' => $central->gender ?? 'any',
                            'is_active' => true,
                            'is_system' => true,
                            'family_name' => $central->family_name,
                            'parent_id' => null,
                        ]
                    );
                }
                foreach ($central_vaccinations as $central) {
                    if (!$central->parent_id) {
                        continue;
                    }
                    $child = Vaccination::where('vaccination_parent_id', $central->id)
                        ->where('user_id', $user->id)
                        ->first();

                    $parent = Vaccination::where('vaccination_parent_id', $central->parent_id)
                        ->where('user_id', $user->id)
                        ->first();

                    if ($child && $parent) {
                        $child->parent_id = $parent->id;
                        $child->save();
                    }
                }
            }
        });
    }
}
