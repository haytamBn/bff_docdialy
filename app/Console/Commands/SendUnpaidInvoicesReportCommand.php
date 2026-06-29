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
        $unpaidInvoices = Invoice::with(['cabinet', 'payments'])
            ->whereNotIn('status', ['paid', 'canceled'])
            ->whereRaw(
                "total > COALESCE((SELECT SUM(amount) FROM payments WHERE payments.invoice_id = invoices.id AND payments.deleted_at IS NULL), 0)"
            )
            ->orderBy('due_date', 'asc')
            ->get();

        $email = env('BCC_CARE_EMAIL', 'care@docdialy.com');

        Mail::to($email)->send(new UnpaidInvoicesReportMail($unpaidInvoices));

        $this->info("Unpaid invoices report successfully sent to {$email}. Total invoices: {$unpaidInvoices->count()}.");
    }
}
