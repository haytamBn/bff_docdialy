<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendSmsWarningMail extends Mailable
{
    use Queueable, SerializesModels;

    public $details;
    public $cabinet_name;
    public $consumption;
    /**
     * Create a new message instance.
     *
     * @param array $details
     */
    public function __construct(array $details)
    {
        $this->details = $details;
        $this->cabinet_name = $details['cabinet_name'];
        $this->consumption = $details['consumption']; 
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): self
    {
        $bcc_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');

        return $this->subject('Docdialy: Renouvellement solde SMS', $this->consumption)
                    ->view('emails.email_sms_warining')
                    ->bcc($bcc_email);
    }
}
