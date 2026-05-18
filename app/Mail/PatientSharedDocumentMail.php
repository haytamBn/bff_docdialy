<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PatientSharedDocumentMail extends Mailable implements ShouldQueue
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

    public function __construct($details)
    {
        $this->patient_first_name = $details['patient_first_name'];
        $this->patient_last_name = $details['patient_last_name'];
        $this->doctor_name = $details['doctor_name'];
    }

    public function build(): self
    {
        $bcc_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        return $this->subject('Docdialy - Partage des documents médicaux')
            ->view('emails.patient-shared-document')
            ->bcc($bcc_email);
    }
}
