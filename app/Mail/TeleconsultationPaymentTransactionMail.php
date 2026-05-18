<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TeleconsultationPaymentTransactionMail extends Mailable
{
    use Queueable, SerializesModels;


    public $date;
    public $time;
    public $transaction_number;
    public $amount;
    public $patient_name;
    public $cabinet_name;
    public $is_booked_from_website;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->date = $data['date'];
        $this->time = $data['time'];
        $this->transaction_number = $data['transaction_number'];
        $this->amount = $data['amount'];
        $this->patient_name = $data['patient_name'];
        $this->cabinet_name = $data['cabinet_name'];
        $this->is_booked_from_website = $data['is_booked_from_website'] === true ? 'WEBSITE' : 'ERP';
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject($this->is_booked_from_website . ' - Paiement téléconsultation en ligne - ' . $this->cabinet_name)->view('emails.payment_transaction');
    }
}
