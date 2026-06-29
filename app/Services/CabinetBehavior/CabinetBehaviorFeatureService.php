<?php

namespace App\Services\CabinetBehavior;

use App\Models\Central\Cabinet;
use App\Models\Central\CabinetBehaviorFeature;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceHistory;
use Carbon\Carbon;

class CabinetBehaviorFeatureService
{
    public function computeForAllCabinets()
    {
        $cabinetIds = Invoice::select('cabinet_id')
            ->whereNotNull('cabinet_id')
            ->distinct()
            ->pluck('cabinet_id');

        $features = [];
        foreach ($cabinetIds as $cabinetId) {
            $cabinet = Cabinet::find($cabinetId);
            if (!$cabinet) {
                continue;
            }

            $features[] = $this->computeAndStore($cabinet);
        }

        return $features;
    }

    public function computeAndStore(Cabinet $cabinet)
    {
        $data = $this->compute($cabinet);

        return CabinetBehaviorFeature::updateOrCreate(
            ['cabinet_id' => $cabinet->id],
            $data
        );
    }

    public function compute(Cabinet $cabinet)
    {
        $invoices = Invoice::with(['payments'])
            ->where('cabinet_id', $cabinet->id)
            ->get();

        $today = Carbon::today();
        $totalInvoices = $invoices->count();
        $totalInvoiced = round($invoices->sum('total'), 2);
        $totalPaid = 0;
        $unpaidAmount = 0;
        $paidInvoices = 0;
        $overdueInvoices = 0;
        $paidOnTime = 0;
        $delaySum = 0;
        $delayCount = 0;
        $maxDelay = 0;

        foreach ($invoices as $invoice) {
            $invoicePaid = round($invoice->payments->sum('amount'), 2);
            $totalPaid += $invoicePaid;

            $remaining = max(round($invoice->total - $invoicePaid, 2), 0);
            $unpaidAmount += $remaining;

            $dueDate = $invoice->due_date ? Carbon::parse($invoice->due_date)->startOfDay() : null;
            $isOverdue = $remaining > 0 && $dueDate && $dueDate->lt($today);

            if ($invoice->status === 'overdue' || $isOverdue) {
                $overdueInvoices++;
            }

            if ($invoicePaid >= $invoice->total && $invoice->payments->count() > 0) {
                $paidInvoices++;
                $lastPaymentDate = $invoice->payments
                    ->pluck('payment_date')
                    ->filter()
                    ->map(function ($date) {
                        return Carbon::parse($date)->startOfDay();
                    })
                    ->sort()
                    ->last();

                if ($dueDate && $lastPaymentDate) {
                    if ($lastPaymentDate->lte($dueDate)) {
                        $paidOnTime++;
                    }

                    $delay = max($dueDate->diffInDays($lastPaymentDate, false), 0);
                    $delaySum += $delay;
                    $delayCount++;
                    $maxDelay = max($maxDelay, $delay);
                }
            }
        }

        $reminderCount = InvoiceHistory::whereIn('invoice_id', $invoices->pluck('id'))
            ->whereIn('action', [
                'payment_reminder_before_due',
                'payment_reminder_overdue',
                'payment_reminder_overdue_repeat',
            ])
            ->count();

        $onTimePaymentRate = $paidInvoices > 0 ? round(($paidOnTime / $paidInvoices) * 100, 2) : 0;
        $averageDelay = $delayCount > 0 ? round($delaySum / $delayCount, 2) : 0;
        $overdueRate = $totalInvoices > 0 ? round(($overdueInvoices / $totalInvoices) * 100, 2) : 0;
        $paymentCompletionRate = $totalInvoiced > 0 ? round(($totalPaid / $totalInvoiced) * 100, 2) : 0;
        $unpaidAmount = round($unpaidAmount, 2);

        return [
            'total_invoices' => $totalInvoices,
            'paid_invoices' => $paidInvoices,
            'overdue_invoices' => $overdueInvoices,
            'total_invoiced_amount' => $totalInvoiced,
            'total_paid_amount' => round($totalPaid, 2),
            'unpaid_amount' => $unpaidAmount,
            'on_time_payment_rate' => $onTimePaymentRate,
            'average_payment_delay_days' => $averageDelay,
            'max_payment_delay_days' => $maxDelay,
            'reminder_count' => $reminderCount,
            'overdue_rate' => $overdueRate,
            'payment_completion_rate' => $paymentCompletionRate,
            'rule_based_classification' => $this->classify(
                $totalInvoices,
                $onTimePaymentRate,
                $averageDelay,
                $overdueInvoices,
                $unpaidAmount,
                $totalInvoiced,
                $reminderCount
            ),
            'training_label' => $this->trainingLabelFromCabinet($cabinet),
            'calculated_at' => Carbon::now(),
        ];
    }

    public function classify(
        $totalInvoices,
        $paidOnTimeRate,
        $averageDelay,
        $overdueCount,
        $unpaidAmount,
        $totalInvoiced,
        $reminderCount
    ) {
        $unpaidRate = $totalInvoiced > 0 ? ($unpaidAmount / $totalInvoiced) * 100 : 0;

        if ($totalInvoices > 0 && $paidOnTimeRate >= 80 && $overdueCount === 0 && $unpaidAmount <= 0) {
            return 'client_fidele';
        }

        if ($overdueCount >= 3 || $averageDelay > 10 || $unpaidRate > 25 || $reminderCount >= 4) {
            return 'risque_retard';
        }

        if ($overdueCount >= 1 || $averageDelay > 3 || $unpaidAmount > 0 || $reminderCount >= 1) {
            return 'client_a_surveiller';
        }

        return 'client_regulier';
    }

    private function trainingLabelFromCabinet(Cabinet $cabinet)
    {
        if (!$cabinet->domain || strpos($cabinet->domain, 'svm-demo-') !== 0) {
            return null;
        }

        if (strpos($cabinet->domain, 'svm-demo-client-fidele-varie') === 0) {
            return 'client_fidele';
        }

        if (strpos($cabinet->domain, 'svm-demo-client-regulier-varie') === 0) {
            return 'client_regulier';
        }

        if (strpos($cabinet->domain, 'svm-demo-a-surveiller-varie') === 0) {
            return 'client_a_surveiller';
        }

        if (strpos($cabinet->domain, 'svm-demo-risque-retard-varie') === 0) {
            return 'risque_retard';
        }

        return null;
    }
}
