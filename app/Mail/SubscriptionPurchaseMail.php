<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SubscriptionPurchaseMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @var mixed
     */
    public $subscription_name;
    /**
     * @var mixed
     */
    public $cabinet_name;
    /**
     * @var mixed
     */
    public $subscription_price;
    /**
     * @var mixed
     */
    public $coupon_name;

    public function __construct($details)
    {
        $this->subscription_name = $details['subscription_name'];
        $this->cabinet_name = $details['cabinet_name'];
        $this->subscription_price = $details['subscription_price'];
        $this->coupon_name = $details['coupon_name'];
    }

    public function build(): self
    {
        $docdialy_care_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
        return $this->to($docdialy_care_email)->subject('Docdialy - Achat abonnement en ligne "' . $this->subscription_name . '" - Cabinet ' . $this->cabinet_name)->view('emails.subscription-purchase');
    }
}
