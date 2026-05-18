<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PackPurchaseMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @var mixed
     */
    public $pack_name;
    /**
     * @var mixed
     */
    public $cabinet_name;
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
        $this->cabinet_name = $details['cabinet_name'];
        $this->pack_price = $details['pack_price'];
        $this->coupon_name = $details['coupon_name'];
    }

    public function build(): self
    {
        $docdialy_care_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        return $this->to($docdialy_care_email)->subject('Achat du pack ' . $this->pack_name . ' - Cabinet ' . $this->cabinet_name)->view('emails.pack-purchase');
    }
}
