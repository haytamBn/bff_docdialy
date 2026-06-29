<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceHistory;
use Carbon\Carbon;

class CheckOverdueInvoicesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:check-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for overdue invoices and update their status to overdue';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $today = Carbon::now()->startOfDay();

        // Overdue criteria: invoice has an unpaid balance and due_date is in the past
        $invoices = Invoice::whereIn('status', ['pending', 'partially_paid'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->get();

        $count = 0;
        foreach ($invoices as $invoice) {
            // Double check remaining amount
            $paid = $invoice->payments()->sum('amount');
            $remaining = $invoice->total - $paid;

            if ($remaining > 0) {
                $invoice->status = 'overdue';
                $invoice->save();

                // Log custom history
                InvoiceHistory::create([
                    'invoice_id' => $invoice->id,
                    'user_id' => null, // null represents system/cron action
                    'action' => 'marked_overdue',
                    'details' => 'Facture marquée en retard automatiquement par le système.'
                ]);

                $count++;
            }
        }

        $this->info("Successfully marked {$count} invoices as overdue.");
    }
}
