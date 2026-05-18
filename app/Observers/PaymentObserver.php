<?php

namespace App\Observers;

use App\Models\Central\Payment;
use App\Models\Central\Invoice;
use Carbon\Carbon;

class PaymentObserver
{
    public function saved(Payment $payment)
    {
        $this->updateInvoiceStatus($payment->invoice_id);
    }

    public function deleted(Payment $payment)
    {
        $this->updateInvoiceStatus($payment->invoice_id);
    }

    private function updateInvoiceStatus($invoiceId)
    {
        $invoice = Invoice::find($invoiceId);
        if (!$invoice) return;

        $totalPaid = $invoice->payments()->sum('amount');
        $invoiceTotal = $invoice->total;

        if ($totalPaid == 0) {
            $status = 'pending';
        } elseif ($totalPaid < $invoiceTotal) {
            $status = 'partially_paid';
        } else {
            $status = 'paid';
        }

        // Check if overdue
        if ($status !== 'paid' && $invoice->due_date && Carbon::parse($invoice->due_date)->startOfDay()->isPast()) {
            $status = 'overdue';
        }

        $invoice->update(['status' => $status]);
    }
}
