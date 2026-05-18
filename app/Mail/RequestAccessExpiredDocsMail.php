<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RequestAccessExpiredDocsMail
 extends Mailable
{
    use Queueable, SerializesModels;

    public $details;
    public $doctor_name;
    public $patient_name;
    public $document_names;

    public function __construct($details)
    {
        $this->details = $details;
        $this->doctor_name = $details['doctor_name'];
        $this->patient_name = $details['patient_name'];
        $this->document_names = $details['document_names'];
    }

    public function build(): self
    {
        $bcc_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        return $this->subject("Docdialy : Votre médecin a besoin d'accéder à des documents expirés")
            ->view('emails.request-access-expired-docs')
            ->bcc($bcc_email);
    }
}
