<?php

namespace App\Console\Commands;

use App\Mail\InvoicePaymentReminderMail;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceHistory;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendInvoicePaymentRemindersCommand extends Command
{
    protected $signature = 'invoices:send-payment-reminders {--dry-run : Display reminder candidates without sending emails}';

    protected $description = 'Send invoice payment reminders before and after due dates';

    public function handle()
    {
        $today = Carbon::now()->startOfDay();
        $invoices = Invoice::with(['cabinet', 'payments'])
            ->whereNotIn('status', ['paid', 'canceled'])
            ->whereNotNull('due_date')
            ->whereRaw(
                "total > COALESCE((SELECT SUM(amount) FROM payments WHERE payments.invoice_id = invoices.id AND payments.deleted_at IS NULL), 0)"
            )
            ->get();

        $dryRun = (bool) $this->option('dry-run');
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($invoices as $invoice) {
            $reminder = $this->resolveReminder($invoice, $today);

            if (!$reminder) {
                $skipped++;
                continue;
            }

            $recipient = optional($invoice->cabinet)->email;
            if (!$recipient) {
                $skipped++;
                continue;
            }

            if ($this->alreadySentToday($invoice, $reminder['action'], $today)) {
                $skipped++;
                continue;
            }

            if ($dryRun) {
                $this->line(sprintf(
                    '[DRY RUN] %s -> %s (%s, %s jours)',
                    $invoice->reference,
                    $recipient,
                    $reminder['action'],
                    $reminder['days']
                ));
                $sent++;
                continue;
            }

            try {
                Mail::to($recipient)->send(
                    new InvoicePaymentReminderMail($invoice, $reminder['type'], $reminder['days'])
                );

                InvoiceHistory::create([
                    'invoice_id' => $invoice->id,
                    'user_id' => null,
                    'action' => $reminder['action'],
                    'details' => $reminder['details'],
                ]);

                $sent++;
            } catch (\Throwable $e) {
                $this->error(sprintf(
                    'Failed to send reminder for invoice %s to %s: %s',
                    $invoice->reference,
                    $recipient,
                    $e->getMessage()
                ));

                Log::error('Failed to send invoice payment reminder', [
                    'invoice_id' => $invoice->id,
                    'recipient' => $recipient,
                    'error' => $e->getMessage(),
                ]);
                $failed++;
            }
        }

        $prefix = $dryRun ? 'Invoice payment reminder candidates' : 'Invoice payment reminders sent';
        $this->info("{$prefix}: {$sent}. Skipped: {$skipped}. Failed: {$failed}.");
    }

    private function resolveReminder(Invoice $invoice, Carbon $today): ?array
    {
        $dueDate = Carbon::parse($invoice->due_date)->startOfDay();
        $daysUntilDue = $today->diffInDays($dueDate, false);

        if ($daysUntilDue === 5) {
            return [
                'type' => 'before_due',
                'days' => 5,
                'action' => 'payment_reminder_before_due',
                'details' => 'Email de rappel envoyé au cabinet : échéance de la facture dans 5 jours.',
            ];
        }

        if ($daysUntilDue < 0) {
            $daysOverdue = $dueDate->diffInDays($today);

            if ($daysOverdue === 1) {
                return [
                    'type' => 'overdue',
                    'days' => $daysOverdue,
                    'action' => 'payment_reminder_overdue',
                    'details' => 'Email de rappel envoyé au cabinet : facture en retard.',
                ];
            }

            if ($daysOverdue > 1 && $daysOverdue % 5 === 0) {
                return [
                    'type' => 'overdue',
                    'days' => $daysOverdue,
                    'action' => 'payment_reminder_overdue_repeat',
                    'details' => "Email de relance envoyé au cabinet : facture en retard depuis {$daysOverdue} jours.",
                ];
            }
        }

        return null;
    }

    private function alreadySentToday(Invoice $invoice, string $action, Carbon $today): bool
    {
        return InvoiceHistory::where('invoice_id', $invoice->id)
            ->where('action', $action)
            ->whereDate('created_at', $today->toDateString())
            ->exists();
    }
}
