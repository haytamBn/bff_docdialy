<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class demoProRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    // Object request demo pro
    public $request;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($request)
    {
        $this->request = $request;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject("Docdialy Pro - Demande d'inscription")->view('emails.demoPro');
    }
}
