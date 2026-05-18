<?php

namespace App\Observers;

use App\Appointment;
use App\Models\Central\CentralDoctor;
use App\Models\Central\GlobalAppointment;

class TenantAppointmentObserver
{
    /**
     * Handle the appointment "created" event.
     *
     * @param  \App\Appointment  $appointment
     * @return void
     */
    public function saved(Appointment $appointment)
    {
        $tenant_id = tenant('id');
        if($tenant_id){
            $central_doctor=CentralDoctor::where([
                ['tenant_doctor_id',$appointment->doctor_id],
                ['tenant_id',$tenant_id]
            ])->first();
            if($central_doctor){
                $global_tenant=GlobalAppointment::where([
                    ['tenant_appointment_id',$appointment->id],
                    ['tenant_id',$tenant_id]
                ])->first();
                if($global_tenant){
                    $global_tenant->central_doctor_id=$central_doctor->id;
                    $global_tenant->start_date=$appointment->start_date;
                    $global_tenant->end_date=$appointment->end_date;
                    $global_tenant->type_appointment_id=$appointment->type_id;
                    $global_tenant->type_appointment_object=$appointment->type->toArray();
                    $global_tenant->status=$appointment->status;
                    $global_tenant->tenant_appointment_object=$appointment->toArray();
                    if($appointment->patient->central_patient_id){
                        $global_tenant->central_patient_id=$appointment->patient->central_patient_id;
                    }
                }else{
                    $global_tenant=new GlobalAppointment() ;
                    if($appointment->patient->central_patient_id){
                        $global_tenant->central_patient_id=$appointment->patient->central_patient_id;
                    }
                    $global_tenant->central_doctor_id=$central_doctor->id;
                    $global_tenant->start_date=$appointment->start_date;
                    $global_tenant->end_date=$appointment->end_date;
                    $global_tenant->type_appointment_id=$appointment->type_id;
                    $global_tenant->type_appointment_object=$appointment->type->toArray();
                    $global_tenant->tenant_appointment_id=$appointment->id;
                    $global_tenant->status=$appointment->status;
                    $global_tenant->tenant_appointment_object=$appointment->toArray();
                    $global_tenant->tenant_id=$tenant_id;
                }
                $global_tenant->save();
            }
        }




    }

    /**
     * Handle the appointment "saved" event.
     *
     * @param  \App\Appointment  $appointment
     * @return void
     */
    public function created(Appointment $appointment)
    {

    }

    /**
     * Handle the appointment "updated" event.
     *
     * @param  \App\Appointment  $appointment
     * @return void
     */
    public function updated(Appointment $appointment)
    {
        //
    }

    /**
     * Handle the appointment "deleted" event.
     *
     * @param  \App\Appointment  $appointment
     * @return void
     */
    public function deleted(Appointment $appointment)
    {
        //
    }

    /**
     * Handle the appointment "restored" event.
     *
     * @param  \App\Appointment  $appointment
     * @return void
     */
    public function restored(Appointment $appointment)
    {
        //
    }

    /**
     * Handle the appointment "force deleted" event.
     *
     * @param  \App\Appointment  $appointment
     * @return void
     */
    public function forceDeleted(Appointment $appointment)
    {
        //
    }
}
