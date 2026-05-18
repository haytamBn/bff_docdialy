<?php

namespace App\Jobs;

use App\Appointment;
use App\SentSmsHistory;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AppointementNotificationSMSJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    private $phone;
    private $message;
    private $tenant_id;
    private $appointment;


    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $phone, string $message, string $tenant_id, Appointment $appointment)
    {
        $this->phone = $phone;
        $this->message = $message;
        $this->tenant_id = $tenant_id;
        $this->appointment = $appointment;
    }

    /**
     * Execute the job.
     *
     * @throws GuzzleException
     */
    public function handle(): void
    {
        if ($this->phone && $this->message) {
            if($this->appointment->is_booked_from_website === true){
                updateConsumptionSMSBooking($this->tenant_id);
            }
            if (bulkSMSService($this->phone, $this->message)) {
                if($this->appointment->is_booked_from_website === false){
                    updateConsumptionSMS($this->tenant_id);
                }
                /*else{
                    updateConsumptionSMSBooking($this->tenant_id);
                }*/
                SentSmsHistory::create([
                    'message' => $this->message,
                    'patient_tel' => $this->appointment->patient->first_name . ' ' . $this->appointment->patient->last_name . ' - ' . $this->phone,
                    'type_sms' => ($this->appointment->status === "canceled") ? 'appointment_cancellation_sms' : 'appointment_confirmation_sms',
                    'doctor_id' => $this->appointment->doctor_id,
                ]);
                Log::channel('bulksms')->info('tenant :' . $this->tenant_id . ' - message sent to ' . $this->phone . ' - message  : ' . $this->message);

            } else {
                Log::channel('bulksms')->critical('tenant :' . $this->tenant_id . ' - message not sent to ' . $this->phone . ' - message  : ' . $this->message);
            }

        }
    }
}
