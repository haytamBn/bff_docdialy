<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendSupportResponseMail extends Mailable
{
    use Queueable, SerializesModels;

    public $details;
    public $doctor_name;
    public $ticket_number;
    public $response;

    /**
     * Create a new message instance.
     *
     * @param array $details
     */
    public function __construct(array $details)
    {
        $this->details = $details;
        $this->doctor_name = $details['doctor_name'];
        $this->ticket_number = $details['ticket_number'];
        $this->response = $details['response'];
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): self
    {
        $bcc_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        
        return $this->subject('Docdialy: Réponse ticket support N°' . $this->ticket_number)
                    ->view('emails.email_ticket_response')
                    ->bcc($bcc_email);
    }
}
