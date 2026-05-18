<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SameDayAppointmentsMail extends Mailable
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
    public $civility;
    /**
     * @var mixed
     */
    public $doctor_name;
    /**
     * @var mixed
     */
    public $appointment_date;
    /**
     * @var mixed
     */
    public $patient_id;
    /**
     * @var mixed
     */
    public $doctor_id;

    public function __construct($details)
    {
        $this->patient_first_name = $details['patient_first_name'];
        $this->patient_last_name = $details['patient_last_name'];
        $this->doctor_name = $details['doctor_name'];
        $this->appointment_date = $details['appointment_date'];
        $this->patient_id = $details['patient_id'];
        $this->doctor_id = $details['doctor_id'];
    }

    public function build(): self
    {
        $docdialy_care_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        return $this->to($docdialy_care_email)->subject('WEBSITE - Tentative de prise de rendez-vous en double - [Patient: ' . $this->patient_last_name . ' ' . $this->patient_first_name . ']')->view('emails.same-day-appointments');
    }
}
