<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UnpaidInvoicesReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var mixed
     */
    public $unpaidInvoices;

    public function __construct($unpaidInvoices)
    {
        $this->unpaidInvoices = $unpaidInvoices;
    }

    public function build(): self
    {
        return $this->subject('Docdialy - Rapport mensuel des factures impayées')
                    ->view('emails.unpaid-invoices-report');
    }
}
