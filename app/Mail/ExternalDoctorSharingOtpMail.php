<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ExternalDoctorSharingOtpMail
 extends Mailable
{
    use Queueable, SerializesModels;

    public $details;
    public $doctor_name;
    public $otp_code;

    public function __construct($details)
    {
        $this->details = $details;
        $this->doctor_name = $details['doctor_name'];
        $this->otp_code = $details['otp_code'];
    }

    public function build(): self
    {
        return $this->subject('Docdialy : Code de vérification - Accès sécurisé aux documents')
            ->view('emails.external-doctor-sharing-otp');
    }
}
