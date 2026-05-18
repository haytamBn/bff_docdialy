<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VerificationEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $patient;
    public $url_verify;

    public function __construct($patient)
    {
        $this->patient = $patient;
        $this->url_verify=$patient->email_verification_token;
    }

    public function build()
    {
        return $this->view('emails.verifyEmail');
    }
}
