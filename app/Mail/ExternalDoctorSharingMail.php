<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ExternalDoctorSharingMail
 extends Mailable
{
    use Queueable, SerializesModels;

    public $details;
    public $doctor_name;
    public $patient_name;
    public $sharing_url;

    public function __construct($details)
    {
        $this->details = $details;
        $this->doctor_name = $details['doctor_name'];
        $this->patient_name = $details['patient_name'];
        $this->sharing_url = $details['sharing_url'];
    }

    public function build(): self
    {
        $bcc_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        return $this->subject('Docdialy : Partage de nouveaux documents')
            ->view('emails.external-doctor-sharing')
            ->bcc($bcc_email);
    }
}
