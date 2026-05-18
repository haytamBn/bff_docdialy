<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PatientPackPurchaseMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var mixed
     */
    public $pack_name;
    /**
     * @var mixed
     */
    public $patient_name;
    /**
     * @var mixed
     */
    public $pack_price;
    /**
     * @var mixed
     */
    public $coupon_name;

    public function __construct($details)
    {
        $this->pack_name = $details['pack_name'];
        $this->patient_name = $details['patient_name'];
        $this->pack_price = $details['pack_price'];
        $this->coupon_name = $details['coupon_name'];
    }

    public function build(): self
    {
        $docdialy_care_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        return $this->to($docdialy_care_email)->subject('Achat du pack ' . $this->pack_name . ' - Patient ' . $this->patient_name)->view('emails.patient-pack-purchase');
    }
}
