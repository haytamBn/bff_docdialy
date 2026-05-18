<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PendingBookOnlineAppointmentMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var mixed
     */
    public $patient_first_name;
    /**
     * @var mixed
     */
    public $patient_last_name;
    /**
     * @var mixed
     */
    public $doctor_name;
    /**
     * @var mixed
     */
    public $appointment_date;

    public function __construct($details)
    {
        $this->patient_first_name = $details['patient_first_name'];
        $this->patient_last_name = $details['patient_last_name'];
        $this->doctor_name = $details['doctor_name'];
        $this->appointment_date = $details['appointment_date'];
    }

    public function build(): self
    {
        $bcc_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        return $this->subject('RDV en ligne en attente de confirmation')->view('emails.pending-book-online-appointment')->bcc($bcc_email);
    }
}
