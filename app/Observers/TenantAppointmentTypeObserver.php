<?php

namespace App\Observers;

use App\AppointmentType;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralDoctorSpecialitie;
use App\UserSpecialities;

class TenantAppointmentTypeObserver
{
    /**
     * Handle the appointment type "created" event.
     *
     * @param  AppointmentType  $appointmentType
     * @return void
     */
    public function created(AppointmentType $appointmentType)
    {
        $tenant_id = tenant('id');
        if ($tenant_id) {
            $cabinet = Cabinet::where('tenant_id', $tenant_id)->first();
            if ($appointmentType->bookOnline && $cabinet && $tenant_id) {

                $central_doctor = CentralDoctor::withTrashed()
                    ->where([
                        ['tenant_id', $tenant_id],
                        ['tenant_doctor_id', $appointmentType->doctor_id],
                    ])->first();
                if ($central_doctor === null) {
                    $central_doctor = $this->createCentralDoctor($appointmentType, $tenant_id, $cabinet);
                } elseif ($central_doctor->trashed()) {
                    $central_doctor->restore();
                    fillJsonFieldsCentralDoctor($central_doctor, $appointmentType->doctor_id);

                }

                if ($appointmentType->isRemote) {
                    $central_doctor->is_remote = true;
                } elseif ($appointmentType->isAtHome) {
                    $central_doctor->is_home = true;
                } else {
                    $central_doctor->is_office = true;
                }
                $appointmentTypeQuery = $this->bookingAppointmentTypeQuery($appointmentType->doctor_id);
                $appointmentTypeQuery = $appointmentTypeQuery->get()->map(function ($appointment_type) {
                    $flag = $appointment_type->bookingToArray()['flag'] ?? null;
                    $appointment_type->flag = $flag;
                    return $appointment_type;
                });
                $slots = getFreeSlots($central_doctor);
                // $user = User::find($appointmentType->doctor_id);
                // $slots = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);
                $central_doctor->booking_json = $slots;
                $central_doctor->appointment_types_json = $appointmentTypeQuery;
                $central_doctor->save();
            }
        }


    }

    public function createCentralDoctor(AppointmentType $appointmentType, $tenant_id, Cabinet $cabinet): CentralDoctor
    {
        $central_doctor = new CentralDoctor();
        $central_doctor->name = $appointmentType->doctor->first_name . ' ' . $appointmentType->doctor->last_name;
        $central_doctor->email = $appointmentType->doctor->email;
        $central_doctor->phone = $appointmentType->doctor->mobile;
        $central_doctor->city_id = $cabinet->city_id;
        $central_doctor->address = $cabinet->address;
        $central_doctor->country_id = optional($cabinet->city)->country_id;
        $central_doctor->tenant_doctor_id = $appointmentType->doctor_id;
        $central_doctor->tenant_id = $tenant_id;
        $central_doctor->save();

        $specialities = UserSpecialities::where('doctor_id', $central_doctor->tenant_doctor_id)->get();
        foreach ($specialities as $speciality) {
            $central_doctor_specialty = new CentralDoctorSpecialitie();
            $central_doctor_specialty->speciality_id = $speciality->speciality_id;
            $central_doctor_specialty->central_doctor_id = $central_doctor->id;
            $central_doctor_specialty->save();
        }
        fillJsonFieldsCentralDoctor($central_doctor, $appointmentType->doctor_id);
        return $central_doctor;
    }

    public function bookingAppointmentTypeQuery($doctor_id)
    {
        return AppointmentType::where([
            ['isActive', 1],
            ['bookOnline', 1],
            ['doctor_id', $doctor_id]
        ]);
    }

    /**
     * Handle the appointment type "updated" event.
     *
     * @param  AppointmentType  $appointmentType
     * @return bool
     */
    public function updated(AppointmentType $appointmentType)
    {
        $tenant_id = tenant('id');

        if (!$tenant_id) {
            return false;
        }

        $cabinet = Cabinet::where('tenant_id', $tenant_id)->first();
        $central_doctor = CentralDoctor::withTrashed()
            ->where(function ($query) use ($tenant_id, $appointmentType) {
                $query->where(function ($q) use ($tenant_id, $appointmentType) {
                    $q->where('tenant_id', $tenant_id)
                        ->where('tenant_doctor_id', $appointmentType->doctor_id);
                })->orWhere(function ($q) use ($tenant_id, $appointmentType) {
                    $q->where('old_tenant_id', $tenant_id)
                        ->where('old_tenant_doctor_id', $appointmentType->doctor_id);
                });
            })
            ->first();

        if ($appointmentType->bookOnline === true) {
            if ($central_doctor === null) {
                $central_doctor = $this->createCentralDoctor($appointmentType, $tenant_id, $cabinet);
            } elseif ($central_doctor->trashed()) {
                $central_doctor->restore();
                fillJsonFieldsCentralDoctor($central_doctor, $appointmentType->doctor_id);
            } elseif (
                $central_doctor->tenant_id === null &&
                $central_doctor->old_tenant_id == $tenant_id &&
                $central_doctor->old_tenant_doctor_id == $appointmentType->doctor_id
            ) {
                $central_doctor->tenant_id = $central_doctor->old_tenant_id;
                $central_doctor->tenant_doctor_id = $central_doctor->old_tenant_doctor_id;
                $central_doctor->old_tenant_id = null;
                $central_doctor->old_tenant_doctor_id = null;
                $central_doctor->save();
                fillJsonFieldsCentralDoctor($central_doctor, $appointmentType->doctor_id);
            }

            if ($appointmentType->isRemote == true) {
                $central_doctor->is_remote = true;
            }

            if ($appointmentType->isAtHome == true) {
                $central_doctor->is_home = true;
            }

            if ($appointmentType->isRemote == false && $appointmentType->isAtHome == false) {
                $central_doctor->is_office = true;
            }

            $appointmentTypeQuery = $this->bookingAppointmentTypeQuery($appointmentType->doctor_id);

            if (!$this->appointmentTypeExists($appointmentTypeQuery, 'is_remote')) {
                $central_doctor->is_remote = false;
            }

            if (!$this->appointmentTypeExists($appointmentTypeQuery, 'is_home')) {
                $central_doctor->is_home = false;
            }

            if (!$this->appointmentTypeExists($appointmentTypeQuery, 'is_office')) {
                $central_doctor->is_office = false;
            }
            $appointmentTypeQuery = $appointmentTypeQuery->get()->map(function ($appointment_type) {
                $flag = $appointment_type->bookingToArray()['flag'] ?? null;
                $appointment_type->flag = $flag;
                return $appointment_type;
            });
            $slots = getFreeSlots($central_doctor);
            // $user = User::find($appointmentType->doctor_id);
            // $slots = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);
            $central_doctor->booking_json = $slots;
            $central_doctor->appointment_types_json = $appointmentTypeQuery;
            $central_doctor->save();

            if ($appointmentType->isActive === false) {
                $appointmentTypeCount = $appointmentTypeQuery->count();

                if ($appointmentTypeCount === 0) {
                    $central_doctor->old_tenant_id = $central_doctor->tenant_id;
                    $central_doctor->old_tenant_doctor_id = $central_doctor->tenant_doctor_id;

                    $central_doctor->tenant_id = null;
                    $central_doctor->tenant_doctor_id = null;
                    $central_doctor->booking_json = null;
                    $central_doctor->avatar_json = null;
                    $central_doctor->appointment_types_json = null;
                    $central_doctor->care_acts_json = null;
                    $central_doctor->profile_json = null;
                    $central_doctor->profile_certifications_json = null;
                    $central_doctor->profile_conventions_json = null;
                    $central_doctor->profile_languages_json = null;
                    $central_doctor->profile_other_places_json = null;
                    $central_doctor->profile_super_specialities_json = null;
                    $central_doctor->profile_documents_json = null;

                    $central_doctor->save();
                }
            }
        }

    }

    public function appointmentTypeExists($appointmentTypeQuery, $type): bool
    {
        $appointment_type = clone $appointmentTypeQuery;

        switch ($type) {
            case 'is_home':
                $appointment_type = $appointment_type->where('isAtHome', true);
                break;
            case 'is_office':
                $appointment_type = $appointment_type->where('isAtHome', false)->where('isRemote', false);
                break;
            case 'is_remote':
                $appointment_type = $appointment_type->where('isRemote', true);
                break;
        }

        return $appointment_type->exists();
    }

    /**
     * Handle the appointment type "deleted" event.
     *
     * @param  AppointmentType  $appointmentType
     * @return void
     */
    public function deleted(AppointmentType $appointmentType)
    {
        //
    }

    /**
     * Handle the appointment type "restored" event.
     *
     * @param  AppointmentType  $appointmentType
     * @return void
     */
    public function restored(AppointmentType $appointmentType)
    {
        //
    }

    /**
     * Handle the appointment type "force deleted" event.
     *
     * @param  AppointmentType  $appointmentType
     * @return void
     */
    public function forceDeleted(AppointmentType $appointmentType)
    {
        //
    }
}
