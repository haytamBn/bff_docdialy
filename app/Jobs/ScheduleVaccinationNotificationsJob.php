<?php

namespace App\Jobs;

use App\Models\Central\CentralDoctor;
use App\Models\Central\ScheduledSMS;
use App\Models\Central\ScheduledVaccination;
use App\Notification;
use App\Patient;
use App\PatientVaccination;
use App\Vaccination;
use Carbon\Carbon;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ScheduleVaccinationNotificationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $patient_vaccination;
    public $vaccination;
    public $patient;

    public function __construct(PatientVaccination $patient_vaccination, Vaccination $vaccination, Patient $patient)
    {
        $this->patient_vaccination = $patient_vaccination;
        $this->vaccination = $vaccination;
        $this->patient = $patient;
    }

    public function handle(): void
    {
        $patient_vaccination = $this->patient_vaccination;
        $vaccination = $this->vaccination;
        $patient = $this->patient;

        $tenant_id = tenant('id');
        $doctor = $vaccination->doctor ?? auth()->user();
        $expected_date = Carbon::createFromTimestamp($patient_vaccination->expected_date);

        $message = null;

        if ($doctor->is_sms_ar) {
            $message = "  تذكير بالتلقيح @@@ مع الدكتور @@@@ ، المقرر في " . $expected_date->copy()->locale('ar_MA')->isoFormat('LL');
            $message = str_replace(['@@@@', '@@@'],
                [$doctor->last_name . ' ' . $doctor->first_name, $patient_vaccination->name], $message);
        }
        if ($doctor->is_sms_fr) {
            $message = "Docdialy : Rappel de vaccination " . $patient_vaccination->name . " avec le Dr " . $doctor->last_name . ' ' . $doctor->first_name . ", prévu le " . $expected_date->copy()->locale('fr_FR')->isoFormat('LL');
        }

        // sms
        if ($patient->mobile) {
            $phone = validatingMoroccoPhoneNumber($patient->mobile);
            if ($phone && $message) {
                try {
                    $scheduled_sms = ScheduledSMS::firstWhere([
                        ['tenant_patient_vaccine_id', $patient_vaccination->id],
                        ['tenant_id', $tenant_id],
                        ['isSent', 0],
                    ]);

                    if (!$scheduled_sms) {
                        $scheduled_sms = new ScheduledSMS();
                    }

                    $scheduled_sms->tenant_id = $tenant_id;
                    $scheduled_sms->tenant_patient_vaccine_id = $patient_vaccination->id;
                    $scheduled_sms->mobile = $phone;
                    $scheduled_sms->first_name_patient = $patient->first_name;
                    $scheduled_sms->last_name_patient = $patient->last_name;
                    $scheduled_sms->first_name_doctor = $doctor->first_name;
                    $scheduled_sms->last_name_doctor = $doctor->last_name;
                    $scheduled_sms->formatted_message = $message;
                    $scheduled_sms->scheduled_date_timestamp = $expected_date->copy()->subDays($patient_vaccination->threshold ?? 0)->timestamp;
                    $scheduled_sms->scheduled_date = $expected_date->copy()->subDays($patient_vaccination->threshold ?? 0)->toDateString();
                    $scheduled_sms->save();
                } catch (Exception $exception) {
                    Log::error("Failed to save ScheduledSMS in ScheduleVaccinationNotificationsJob : " . $exception->getMessage(),
                        [
                            'exception' => $exception
                        ]);
                }
            }
        }

        try {
            // scheduled vaccination
            $scheduled_vaccination = ScheduledVaccination::firstWhere([
                ['tenant_patient_vaccine_id', $patient_vaccination->id],
                ['tenant_id', $tenant_id],
                ['is_email_sent', 0],
                ['is_ps_sent', 0],
            ]);

            if (!$scheduled_vaccination) {
                $scheduled_vaccination = new ScheduledVaccination();
            }

            $central_doctor_id = null;
            if (!empty($doctor) && !empty($doctor->id) && !empty($tenant_id)) {
                $central_doctor_id = CentralDoctor::where('tenant_doctor_id', $doctor->id)
                    ->where('tenant_id', $tenant_id)
                    ->value('id');
            }

            $scheduled_vaccination->tenant_id = $tenant_id ?? null;
            $scheduled_vaccination->tenant_patient_vaccine_id = $patient_vaccination->id ?? null;
            $scheduled_vaccination->tenant_doctor_id = $doctor->id ?? null;
            $scheduled_vaccination->tenant_doctor_email = $doctor->email ?? null;
            $scheduled_vaccination->tenant_doctor_first_name = $doctor->first_name ?? null;
            $scheduled_vaccination->tenant_doctor_last_name = $doctor->last_name ?? null;
            $scheduled_vaccination->tenant_vaccine_id = $vaccination->id ?? null;
            $scheduled_vaccination->vaccine_name = $patient_vaccination->name ?? null;
            $scheduled_vaccination->vaccine_threshold = $patient_vaccination->threshold ?? 0;
            $scheduled_vaccination->vaccine_expected_date_timestamp = $expected_date->copy()->timestamp;
            $scheduled_vaccination->vaccine_scheduled_date_timestamp = $expected_date->copy()->subDays($patient_vaccination->threshold ?? 0)->timestamp;
            $scheduled_vaccination->vaccine_scheduled_date = $expected_date->copy()->subDays($patient_vaccination->threshold ?? 0)->toDateString();
            $scheduled_vaccination->tenant_patient_id = $patient->id ?? null;
            $scheduled_vaccination->tenant_patient_first_email = $patient->email ?? null;
            $scheduled_vaccination->tenant_patient_first_name = $patient->first_name ?? null;
            $scheduled_vaccination->tenant_patient_last_name = $patient->last_name ?? null;

            $scheduled_vaccination->central_patient_id = $patient->resolveCentralPatientId(true);
            $scheduled_vaccination->central_doctor_id = $central_doctor_id;

            $scheduled_vaccination->formatted_message = $message;
            $scheduled_vaccination->save();
        } catch (Exception $exception) {
            Log::error("Failed to save ScheduledVaccination in ScheduleVaccinationNotificationsJob : " . $exception->getMessage(),
                [
                    'exception' => $exception
                ]);
        }
        try {
            // local notification
            $notification = Notification::firstWhere([
                ['push_notifiable_id', $patient_vaccination->id],
                ['push_notifiable_type', PatientVaccination::class],
                ['type', 'vaccination'],
                ['tenant_id', $tenant_id],
            ]);
            if (!$notification) {
                $notification = new Notification();
            }
            $message_notification = "Rappel de vaccination du patient " . $patient->last_name . ' ' . $patient->first_name . ", prévu le "
            . $expected_date->copy()->locale('fr_FR')->isoFormat('LL') . ". Type vaccin : " . $patient_vaccination->name ?? $vaccination->name . ".";
            $notification->tenant_id = $tenant_id ?? null;
            $notification->tenant_doctor_id = $doctor->id ?? null;
            $notification->type = 'vaccination';
            $notification->title = 'vaccination_reminder';
            $notification->content = $message_notification;
            $notification->push_notifiable_id = $patient_vaccination->id ?? null;
            $notification->push_notifiable_type = PatientVaccination::class;
            $notification->scheduled_date_timestamp = $expected_date->copy()->subDays($patient_vaccination->threshold ?? 0)->timestamp;
            $notification->scheduled_date = $expected_date->copy()->subDays($patient_vaccination->threshold ?? 0)->toDateString();
            $notification->batch_uuid = Str::uuid();
            $notification->save();
        } catch (Exception $exception) {
            Log::error("Failed to save Notification in ScheduleVaccinationNotificationsJob : " . $exception->getMessage(),
                [
                    'exception' => $exception
                ]);
        }
    }
}
