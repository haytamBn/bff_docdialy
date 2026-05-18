<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CancelationBookOnlineAppointmentMail extends Mailable
{
    use Queueable, SerializesModels;
    public $details;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($details)
    {
        $this->details=$details;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $bcc_email = env('BCC_CARE_EMAIL','care@docdialy.com');
        return $this->subject('Annulation RDV en ligne')->view('emails.cancellingBookOnline')->bcc($bcc_email);
    }
}
