<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Central\Invoice;
use App\Mail\UnpaidInvoicesReportMail;
use Illuminate\Support\Facades\Mail;

class SendUnpaidInvoicesReportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:send-unpaid-report';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send monthly email report to care@docdialy.com containing all unpaid invoices';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        // Fetch all unpaid invoices
        $unpaidInvoices = Invoice::whereIn('status', ['pending', 'overdue'])
            ->with('cabinet')
            ->get()
            ->filter(function ($invoice) {
                // Check that remaining amount is strictly greater than 0
                $paid = $invoice->payments()->sum('amount');
                return ($invoice->total - $paid) > 0;
            });

        $email = env('BCC_CARE_EMAIL', 'care@docdialy.com');

        Mail::to($email)->send(new UnpaidInvoicesReportMail($unpaidInvoices));

        $this->info("Unpaid invoices report successfully sent to {$email}.");
    }
}
