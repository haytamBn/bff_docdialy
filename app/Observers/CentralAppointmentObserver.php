<?php

namespace App\Observers;

use App\AppointmentType;
use App\Jobs\CreateNotificationJob;
use App\Models\Central\CentralAppointment;
use Carbon\Carbon;

class CentralAppointmentObserver
{
    public function created(CentralAppointment $central_appointment): void
    {
        // uncomment if you want appointment pending notification
        /*
        $notification_data = [
            'type' => 'appointment',
            'central_appointment_id' => $central_appointment->id,
            'central_patient_id' => $central_appointment->central_patient_id,
            'tenant_id' => $central_appointment->doctor ? $central_appointment->doctor->tenant_id : null,
            'title' => $central_appointment->status ? 'appointment_' . $central_appointment->status : 'appointment_pending',
        ];

        CreateNotificationJob::dispatch($notification_data);
        */
    }

    public function updated(CentralAppointment $central_appointment): void
    {
        if (
            $central_appointment->isDirty('status') &&
            ($central_appointment->status === 'planned' || $central_appointment->status === 'canceled') &&
            (!$central_appointment->isDirty('reason_for_delete') || $central_appointment->reason_for_delete === 'doctor')
        ) {
            if ($central_appointment->status === 'planned') {
                $status = 'confirmé';
            } elseif ($central_appointment->status === 'canceled') {
                $status = 'annulé';
            }

            $appointment_date = Carbon::createFromTimestamp($central_appointment->start_date)->format('d/m/Y \à H:i');
            $title = 'appointment_' . $central_appointment->status;
            $content = 'Votre rendez-vous avec le Dr.' . optional($central_appointment->doctor)->name . ' prévu le ' . $appointment_date . ' a été ' . $status;

            if (tenant()) {
                $type_appointment = AppointmentType::find($central_appointment->type_appointment_id);
                if ($type_appointment && $central_appointment->status === 'planned'
                    && $type_appointment->bookOnline && $type_appointment->isActive && $type_appointment->isRemote) {
                    if ($type_appointment->prepaid) {
                        $title = 'appointment_payment';
                        $content = 'Afin de confirmer votre rendez-vous avec le Dr.' . optional($central_appointment->doctor)->name . ' prévu le ' . $appointment_date
                            . ', veuillez effectuer le paiement de votre téléconsultation via le lien de paiement qui vous a été envoyé par mail.';
                    } else {
                        $content = 'Votre rendez-vous avec le Dr.' . optional($central_appointment->doctor)->name . ' prévu le ' . $appointment_date . ' a été ' . $status
                            . '. Un lien sécurisé vous sera envoyé par mail pour rejoindre la téléconsultation';
                    }
                }
            }

            $notification_data = [
                [
                    'type' => 'appointment',
                    'central_appointment_id' => $central_appointment->id,
                    'central_patient_id' => $central_appointment->central_patient_id,
                    'tenant_id' => $central_appointment->doctor ? $central_appointment->doctor->tenant_id : null,
                    'title' => $title,
                    'content' => $content,
                    'push_notifiable_id' => $central_appointment->id,
                    'push_notifiable_type' => CentralAppointment::class,
                    'fcm_token' => optional($central_appointment->patient)->fcm_token ?? null,
                    'status' => $status,
                    'push_notification_title' => 'Docdialy : Rendez-vous ' . $status,
                ]
            ];

            CreateNotificationJob::dispatch($notification_data);
        }

        if (
            ($central_appointment->isDirty('start_date') || $central_appointment->isDirty('end_date'))
            && $central_appointment->status === 'planned'
        ) {
            $status = 'modifié';
            $appointment_date = Carbon::createFromTimestamp($central_appointment->start_date)->format('d/m/Y \à H:i');
            $title = 'appointment_updated';
            $content = 'Heure de RDV modifiée avec DR ' . optional($central_appointment->doctor)->name . '. Votre RDV est prévu pour le ' . $appointment_date . '.';

            $notification_data = [
                [
                    'type' => 'appointment',
                    'central_appointment_id' => $central_appointment->id,
                    'central_patient_id' => $central_appointment->central_patient_id,
                    'tenant_id' => $central_appointment->doctor ? $central_appointment->doctor->tenant_id : null,
                    'title' => $title,
                    'content' => $content,
                    'push_notifiable_id' => $central_appointment->id,
                    'push_notifiable_type' => CentralAppointment::class,
                    'fcm_token' => optional($central_appointment->patient)->fcm_token ?? null,
                    'status' => $status,
                    'push_notification_title' => 'Docdialy : Rendez-vous ' . $status,
                ]
            ];

            CreateNotificationJob::dispatch($notification_data);
        }
    }
}
