<?php

namespace App\Observers;

use App\Appointment;
use App\Jobs\AppointementNotificationSMSJob;
use App\Jobs\BookingApointementNotificationSMSJob;
use App\Models\Central\Cabinet;
use App\Models\Central\ScheduledSMS;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TenantAppointmentNotificationSMSObserver
{
    /**
     * Handle the appointment "created" event.
     *
     * @param  Appointment  $appointment
     * @return void
     */
    public function created(Appointment $appointment)
    {
        if ($appointment->patient->mobile) {
            if (!checkConsumptionSMS()) {
                $phone = validatingMoroccoPhoneNumber($appointment->patient->mobile);
                if ($phone) {
                    $tenantId = tenant('id');
                    $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
                    //$message="Docdialy : Rendez-vous confirmé avec ".$cabinet->name." le ".Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL');
                    //AppointementNotificationSMSJob::dispatch($phone,$message,$tenantId);
                    $this->savedScheduledSMS($appointment, $phone, $cabinet);
                }
            } else {
                Log::channel('bulksms')->alert('tenant :' . tenant('id') . ' - check Consumption SMS ');
            }
        }
    }

    public function savedScheduledSMS(Appointment $appointment, string $phone, Cabinet $cabinet): void
    {
        $now = Carbon::now()->startOfDay();
        $startRDV = Carbon::createFromTimestamp($appointment->start_date)->startOfDay();
        if ($startRDV->gt($now)) {
            $scheduledSMS = ScheduledSMS::firstWhere([
                ['tenant_appointment_id', $appointment->id],
                ['tenant_id', tenant('id')],
                ['isSent', 0],
            ]);

            if ($appointment->status === "canceled" && $scheduledSMS) {
                $scheduledSMS->delete();
            } else {
                if (!$scheduledSMS) {
                    if ($appointment->patient->hasFcmToken()) {
                        return;
                    }
                    $scheduledSMS = new ScheduledSMS();
                }

                $message = null;

                /* if ($appointment->doctor->is_sms_ar) {
                    $message = "  تذكير بموعدك المقرر غدًا  مع @@@@ في الساعة " . Carbon::createFromTimestamp($appointment->start_date)->locale('ar_MA')->format('H:i');
                    $message = str_replace('@@@@', $cabinet->name, $message);
                }
                if ($appointment->doctor->is_sms_fr) {
                    $message = "Docdialy : Rappel de rdv avec " . $cabinet->name . " prévu demain à " . Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->format('H:i');
                } */

                if ($appointment->doctor->is_sms_ar) {
                    $message = "  تذكير بموعدك المقرر غدًا مع @@@@";

                    if ($appointment->doctor->show_reminder_time) {
                        $message .= " في الساعة " . Carbon::createFromTimestamp($appointment->start_date)->locale('ar_MA')->format('H:i');
                    }
                    $message = str_replace('@@@@', $cabinet->name, $message);
                }

                if ($appointment->doctor->is_sms_fr) {
                    $message = "Docdialy : Rappel de rdv avec " . $cabinet->name . " prévu demain";

                    if ($appointment->doctor->show_reminder_time) {
                        $message .= " à " . Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->format('H:i');
                    }
                }

                if ($message) {
                    $scheduledSMS->tenant_id = tenant('id');
                    $scheduledSMS->mobile = $phone;
                    $scheduledSMS->first_name_patient = $appointment->patient->first_name;
                    $scheduledSMS->last_name_patient = $appointment->patient->last_name;
                    $scheduledSMS->first_name_doctor = $cabinet->name;
                    $scheduledSMS->formatted_message = $message;
                    $scheduledSMS->appointment_date = $appointment->start_date;
                    $scheduledSMS->tenant_appointment_id = $appointment->id;
                    $scheduledSMS->scheduled_date_timestamp = $appointment->start_date;
                    $scheduledSMS->scheduled_date = $startRDV->subDay();
                    $scheduledSMS->save();
                }
            }

        }
    }

    /**
     * Handle the appointment "saved" event.
     *
     * @param  Appointment  $appointment
     * @return void
     */
    public function saved(Appointment $appointment)
    {
        if ($appointment->patient->mobile && !$appointment->patient->hasFcmToken()) {
            $tenantId = tenant('id');
            $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
            $phone = validatingMoroccoPhoneNumber($appointment->patient->mobile);
            $now = Carbon::now()->getTimestamp();
            if ($phone && $now < $appointment->start_date && $appointment->is_booked_from_website === true) {
                switch ($appointment->status) {
                    case "planned":
                        if ($appointment->wasRecentlyCreated) {
                            if ($appointment->doctor->is_sms_fr) {
                                $message = "Docdialy : RDV confirmé avec " . $cabinet->name . " le " . Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL');
                                BookingApointementNotificationSMSJob::dispatch($phone, $message, $tenantId,
                                    $appointment);
                                $this->savedScheduledSMS($appointment, $phone, $cabinet);
                            }

                            if ($appointment->doctor->is_sms_ar) {
                                $message = " تأكيد موعدك المقرر مع @@@@ يوم " . Carbon::createFromTimestamp($appointment->start_date)->locale('ar_MA')->isoFormat('LLLL');
                                $message = str_replace('@@@@', $cabinet->name, $message);
                                BookingApointementNotificationSMSJob::dispatch($phone, $message, $tenantId,
                                    $appointment);
                                $this->savedScheduledSMS($appointment, $phone, $cabinet);
                            }
                            break;
                        }

                        if ($appointment->wasChanged(['start_date', 'end_date'])) {
                            if ($appointment->doctor->is_sms_fr) {
                                $message = "Docdialy : Heure de RDV modifiée avec DR "
                                    . optional($appointment->doctor)->first_name . ' '
                                    . optional($appointment->doctor)->last_name . ". Votre RDV est prévu pour le " . Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->format('d/m/Y \à H:i');
                                BookingApointementNotificationSMSJob::dispatch($phone, $message, $tenantId,
                                    $appointment);
                                $this->savedScheduledSMS($appointment, $phone, $cabinet);
                            }

                            if ($appointment->doctor->is_sms_ar) {
                                $message = " تم تغيير موعدك مع الدكتور @@@@ . موعدك محدد في " . Carbon::createFromTimestamp($appointment->start_date)->locale('ar_MA')->format('d/m/Y \à H:i');
                                $message = str_replace('@@@@',
                                    optional($appointment->doctor)->first_name . ' ' . optional($appointment->doctor)->last_name,
                                    $message);
                                BookingApointementNotificationSMSJob::dispatch($phone, $message, $tenantId,
                                    $appointment);
                                $this->savedScheduledSMS($appointment, $phone, $cabinet);
                            }
                            break;
                        }
                        break;
                    case "canceled":
                        if ($appointment->doctor->is_sms_fr) {
                            $message = "Docdialy : RDV annulé avec " . $cabinet->name . " le " . Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL');
                            BookingApointementNotificationSMSJob::dispatch($phone, $message, $tenantId, $appointment);
                            $this->savedScheduledSMS($appointment, $phone, $cabinet);
                        }

                        if ($appointment->doctor->is_sms_ar) {
                            $message = " إلغاء الموعد المقرر مع @@@@ يوم " . Carbon::createFromTimestamp($appointment->start_date)->locale('ar_MA')->isoFormat('LLLL');
                            $message = str_replace('@@@@', $cabinet->name, $message);
                            BookingApointementNotificationSMSJob::dispatch($phone, $message, $tenantId, $appointment);
                            $this->savedScheduledSMS($appointment, $phone, $cabinet);

                        }

                        break;
                }

            } elseif (!checkConsumptionSMS() && $phone && $now < $appointment->start_date && $appointment->status === "canceled" && ($appointment->reason_for_delete === 'doctor' || $appointment->reason_for_delete === 'patient')) {

                /* if ($appointment->doctor->is_sms_fr) {
                    $message = "Docdialy : RDV annulé avec " . $cabinet->name . " le " . Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL');
                    AppointementNotificationSMSJob::dispatch($phone, $message, $tenantId, $appointment);
                    $this->savedScheduledSMS($appointment, $phone, $cabinet);
                }

                if ($appointment->doctor->is_sms_ar) {
                    $message = " إلغاء الموعد المقرر مع @@@@ يوم " . Carbon::createFromTimestamp($appointment->start_date)->locale('ar_MA')->isoFormat('LLLL');
                    $message = str_replace('@@@@', $cabinet->name, $message);
                    AppointementNotificationSMSJob::dispatch($phone, $message, $tenantId, $appointment);
                    $this->savedScheduledSMS($appointment, $phone, $cabinet);
                } */

                $showTime = $appointment->doctor->show_cancel_time;

                if ($appointment->doctor->is_sms_fr) {
                    $date = Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR');

                    if ($showTime) {
                        $formattedDate = $date->isoFormat('LLLL');
                    } else {
                        $formattedDate = $date->isoFormat('dddd D MMMM YYYY');
                    }

                    $message = "Docdialy : RDV annulé avec " . $cabinet->name . " le " . $formattedDate;

                    AppointementNotificationSMSJob::dispatch($phone, $message, $tenantId, $appointment);
                    $this->savedScheduledSMS($appointment, $phone, $cabinet);
                }

                if ($appointment->doctor->is_sms_ar) {
                    $date = Carbon::createFromTimestamp($appointment->start_date)->locale('ar_MA');

                    if ($showTime) {
                        $formattedDate = $date->isoFormat('LLLL');
                    } else {
                        $formattedDate = $date->isoFormat('dddd D MMMM YYYY');
                    }

                    $message = " إلغاء الموعد المقرر مع @@@@ يوم " . $formattedDate;
                    $message = str_replace('@@@@', $cabinet->name, $message);

                    AppointementNotificationSMSJob::dispatch($phone, $message, $tenantId, $appointment);
                    $this->savedScheduledSMS($appointment, $phone, $cabinet);
                }

            } elseif (checkConsumptionSMS()) {
                Log::channel('bulksms')->alert('tenant :' . tenant('id') . ' - check Consumption SMS ');
            }
        }
    }

    /**
     * Handle the appointment "updated" event.
     *
     * @param  Appointment  $appointment
     * @return void
     */
    public function updated(Appointment $appointment)
    {


        if ($appointment->patient->mobile) {
            $tenantId = tenant('id');
            $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
            $phone = validatingMoroccoPhoneNumber($appointment->patient->mobile);

            if /*($phone && $appointment->is_booked_from_website === true){
                switch ($appointment->status){
                    case "planned":
                        $message="Docdialy : Rendez-vous confirmé avec ".$cabinet->name." le ".Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL');
                        BookingApointementNotificationSMSJob::dispatch($phone,$message,$tenantId,$appointment);
                        break;
                    case "canceled":
                        $message="Docdialy : Rendez-vous annulé avec ".$cabinet->name." le ".Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL');
                        BookingApointementNotificationSMSJob::dispatch($phone,$message,$tenantId,$appointment);
                        break;
                }
                $this->savedScheduledSMS($appointment, $phone, $cabinet);

            }elseif*/ (!checkConsumptionSMS() && $phone && $appointment->status === "planned" && $appointment->arrived_at === null) {
                $this->savedScheduledSMS($appointment, $phone, $cabinet);
            } elseif (checkConsumptionSMS()) {
                Log::channel('bulksms')->alert('tenant :' . tenant('id') . ' - check Consumption SMS ');
            }
        }

    }

    /**
     * Handle the appointment "deleted" event.
     *
     * @param  Appointment  $appointment
     * @return void
     */
    public function deleted(Appointment $appointment)
    {

    }

    /**
     * Handle the appointment "restored" event.
     *
     * @param  Appointment  $appointment
     * @return void
     */
    public function restored(Appointment $appointment)
    {
        //
    }

    /**
     * Handle the appointment "force deleted" event.
     *
     * @param  Appointment  $appointment
     * @return void
     */
    public function forceDeleted(Appointment $appointment)
    {
        //
    }
}
