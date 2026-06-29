<?php

namespace App\Mail;

use App\Models\Central\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvoicePaymentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $invoice;
    public $reminderType;
    public $days;

    public function __construct(Invoice $invoice, string $reminderType, int $days)
    {
        $this->invoice = $invoice;
        $this->reminderType = $reminderType;
        $this->days = $days;
    }

    public function build(): self
    {
        $subject = $this->reminderType === 'before_due'
            ? 'Docdialy - Rappel échéance facture ' . $this->invoice->reference
            : 'Docdialy - Facture en retard ' . $this->invoice->reference;

        return $this->subject($subject)
            ->view('emails.invoice-payment-reminder')
            ->bcc(env('BCC_CARE_EMAIL', 'care@docdialy.com'));
    }
}
