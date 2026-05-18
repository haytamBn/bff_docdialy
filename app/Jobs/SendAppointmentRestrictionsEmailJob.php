<?php

namespace App\Jobs;

use App\Mail\AppointmentsInRowMail;
use App\Mail\PendingBookOnlineAppointmentMail;
use App\Mail\SameDayAppointmentsMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendAppointmentRestrictionsEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $details;
    public $type;

    public function __construct($details, $type)
    {
        $this->details = $details;
        $this->type = $type;
    }

    public function handle()
    {
        try {
            if ($this->type === 'same_day') {
                Mail::send(new SameDayAppointmentsMail($this->details));
            } elseif ($this->type === 'appointments_in_row') {
                Mail::send(new AppointmentsInRowMail($this->details));
            } elseif ($this->type === 'pending_book_online_appointment') {
                Mail::to($this->details['doctor_email'])->send(new PendingBookOnlineAppointmentMail($this->details));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send SendAppointmentRestrictions mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
