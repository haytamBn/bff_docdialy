<?php

use App\Models\Central\Cabinet;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceHistory;
use App\Models\Central\InvoiceLine;
use App\Models\Central\Offer;
use App\Models\Central\Payment;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AddSvmTrainingCabinetsSeeder extends Seeder
{
    const PREFIX = 'svm-demo';
    const VARIANT = 'varie';
    const INVOICES_PER_CABINET = 10;

    public function run()
    {
        $offer = $this->trainingOffer();
        $createdCabinets = 0;
        $createdInvoices = 0;
        $createdPayments = 0;
        $createdReminders = 0;

        DB::transaction(function () use (
            $offer,
            &$createdCabinets,
            &$createdInvoices,
            &$createdPayments,
            &$createdReminders
        ) {
            foreach ($this->profiles() as $profile) {
                $cabinet = Cabinet::firstOrCreate(
                    ['domain' => $profile['domain']],
                    [
                        'name' => $profile['name'],
                        'email' => $profile['email'],
                        'mobile' => $profile['mobile'],
                        'landline' => $profile['landline'],
                        'address' => $profile['address'],
                        'city_id' => 1,
                        'active' => true,
                        'has_full_application_access' => true,
                    ]
                );

                if ($cabinet->wasRecentlyCreated) {
                    $createdCabinets++;
                }

                if (Invoice::where('cabinet_id', $cabinet->id)->count() >= self::INVOICES_PER_CABINET) {
                    continue;
                }

                foreach ($this->invoiceSpecsForProfile($profile) as $invoiceIndex => $spec) {
                    $reference = $this->invoiceReference($profile['profile_index'], $invoiceIndex + 1);
                    $legacyReference = sprintf('%s-%s-%02d', strtoupper(self::PREFIX), strtoupper($profile['code']), $invoiceIndex + 1);

                    if (Invoice::where('cabinet_id', $cabinet->id)
                        ->where(function ($query) use ($reference, $legacyReference) {
                            $query->where('reference', $reference)
                                ->orWhere('reference', $legacyReference);
                        })
                        ->exists()) {
                        continue;
                    }

                    $invoiceDate = Carbon::now()->subDays($spec['issued_days_ago'])->startOfDay();
                    $dueDate = $invoiceDate->copy()->addDays(30);
                    $subtotal = $spec['subtotal'];
                    $discount = $spec['discount'];
                    $tax = round(($subtotal - $discount) * 0.20, 2);
                    $total = round(($subtotal - $discount) + $tax, 2);

                    $invoice = Invoice::create([
                        'cabinet_id' => $cabinet->id,
                        'reference' => $reference,
                        'status' => 'pending',
                        'subtotal' => $subtotal,
                        'discount' => $discount,
                        'total_tax' => $tax,
                        'total' => $total,
                        'due_date' => $dueDate->toDateString(),
                        'payment_type' => $spec['payment_type'],
                    ]);

                    DB::table('invoices')->where('id', $invoice->id)->update([
                        'created_at' => $invoiceDate,
                        'updated_at' => $invoiceDate,
                    ]);

                    InvoiceLine::create([
                        'invoice_id' => $invoice->id,
                        'category' => 'offer',
                        'product_id' => $offer->id,
                        'price' => $subtotal,
                        'duration' => 1,
                    ]);

                    InvoiceHistory::create([
                        'invoice_id' => $invoice->id,
                        'action' => 'created',
                        'details' => sprintf(
                            'Facture de jeu d entraînement SVM ajoutée pour la classe %s.',
                            $profile['target_label']
                        ),
                        'created_at' => $invoiceDate,
                        'updated_at' => $invoiceDate,
                    ]);

                    foreach ($spec['payments'] as $paymentIndex => $paymentSpec) {
                        $paymentDate = $dueDate->copy()->addDays($paymentSpec['offset_days']);

                        if ($paymentDate->isFuture()) {
                            continue;
                        }

                        $payment = Payment::create([
                            'invoice_id' => $invoice->id,
                            'amount' => $paymentSpec['amount'],
                            'payment_date' => $paymentDate->toDateString(),
                            'payment_method' => $spec['payment_type'],
                            'transaction_reference' => sprintf('%s-PAY-%s-%02d-%02d', strtoupper(self::PREFIX), strtoupper($profile['code']), $invoiceIndex + 1, $paymentIndex + 1),
                            'comment' => 'Paiement généré pour le jeu d entraînement SVM.',
                        ]);

                        DB::table('payments')->where('id', $payment->id)->update([
                            'created_at' => $paymentDate,
                            'updated_at' => $paymentDate,
                        ]);

                        InvoiceHistory::create([
                            'invoice_id' => $invoice->id,
                            'action' => 'payment_received',
                            'details' => sprintf('Paiement SVM de %.2f MAD enregistré.', $paymentSpec['amount']),
                            'created_at' => $paymentDate,
                            'updated_at' => $paymentDate,
                        ]);

                        $createdPayments++;
                    }

                    foreach ($this->remindersForInvoice($spec, $dueDate) as $reminder) {
                        InvoiceHistory::create([
                            'invoice_id' => $invoice->id,
                            'action' => $reminder['action'],
                            'details' => $reminder['details'],
                            'created_at' => $reminder['date'],
                            'updated_at' => $reminder['date'],
                        ]);

                        $createdReminders++;
                    }

                    app(\App\Observers\PaymentObserver::class)->saved(new Payment([
                        'invoice_id' => $invoice->id,
                    ]));

                    $createdInvoices++;
                }
            }
        });

        $this->command->info(
            "SVM training data added: {$createdCabinets} cabinets, {$createdInvoices} invoices, {$createdPayments} payments, {$createdReminders} reminders."
        );
    }

    private function trainingOffer()
    {
        return Offer::firstOrCreate(
            ['name' => 'Pack Entrainement SVM'],
            [
                'nbr_patients' => 500,
                'nbr_users' => 12,
                'storage_size' => 50,
                'active' => true,
                'customized' => false,
            ]
        );
    }

    private function profiles()
    {
        $profiles = [];
        $classes = [
            'client_fidele' => [
                'label' => 'Client fidèle',
                'count' => 25,
                'city' => 'Rabat',
            ],
            'client_regulier' => [
                'label' => 'Client régulier',
                'count' => 25,
                'city' => 'Casablanca',
            ],
            'a_surveiller' => [
                'label' => 'À surveiller',
                'count' => 25,
                'city' => 'Marrakech',
            ],
            'risque_retard' => [
                'label' => 'Risque retard',
                'count' => 25,
                'city' => 'Tanger',
            ],
        ];

        foreach ($classes as $key => $config) {
            for ($i = 1; $i <= $config['count']; $i++) {
                $code = sprintf('%s-%s-%02d', str_replace('_', '-', $key), self::VARIANT, $i);
                $profiles[] = array_merge($config, [
                    'class_key' => $key,
                    'target_label' => $config['label'],
                    'sequence' => $i,
                    'profile_index' => count($profiles) + 1,
                    'code' => $code,
                    'domain' => sprintf('%s-%s', self::PREFIX, $code),
                    'name' => sprintf('%s Série B %02d', $this->classCabinetPrefix($key), $i),
                    'email' => sprintf('%s.serie.b.%02d@docdialy.test', str_replace('_', '.', $key), $i),
                    'mobile' => sprintf('+21266%07d', 3000000 + (count($profiles) + 1)),
                    'landline' => sprintf('+21252%07d', 2000000 + (count($profiles) + 1)),
                    'address' => sprintf('Adresse de démonstration SVM, %s', $config['city']),
                ]);
            }
        }

        return $profiles;
    }

    private function invoiceSpecsForProfile(array $profile)
    {
        $specs = [];
        $states = $this->statesForProfile($profile['class_key'], $profile['sequence']);

        foreach ($states as $index => $state) {
            $seed = $this->seed($profile['sequence'], $index, strlen($profile['class_key']));
            $subtotal = 1450 + (($seed % 17) * 135) + (($index % 4) * 410) + (($profile['sequence'] % 9) * 57);
            $discount = $seed % 5 === 0 ? 80 + (($seed % 4) * 45) : 0;
            $paymentType = ['bank_transfer', 'bank_card', 'bank_check', 'cash_payment'][($seed + $index) % 4];
            $total = round(($subtotal - $discount) * 1.20, 2);

            $specs[] = [
                'state' => $state,
                'issued_days_ago' => $this->issuedDaysAgo($state, $index, $profile['sequence']),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'payment_type' => $paymentType,
                'payments' => $this->paymentsForState($state, $total, $index, $profile['sequence']),
            ];
        }

        return $specs;
    }

    private function statesForProfile($classKey, $sequence)
    {
        $patterns = [
            'client_fidele' => [
                ['paid_on_time' => 9, 'paid_late' => 0, 'partial_overdue' => 0, 'unpaid_overdue' => 0, 'pending_future' => 1],
                ['paid_on_time' => 8, 'paid_late' => 1, 'partial_overdue' => 0, 'unpaid_overdue' => 0, 'pending_future' => 1],
                ['paid_on_time' => 7, 'paid_late' => 2, 'partial_overdue' => 0, 'unpaid_overdue' => 0, 'pending_future' => 1],
            ],
            'client_regulier' => [
                ['paid_on_time' => 6, 'paid_late' => 2, 'partial_overdue' => 0, 'unpaid_overdue' => 0, 'pending_future' => 2],
                ['paid_on_time' => 5, 'paid_late' => 3, 'partial_overdue' => 1, 'unpaid_overdue' => 0, 'pending_future' => 1],
                ['paid_on_time' => 7, 'paid_late' => 1, 'partial_overdue' => 1, 'unpaid_overdue' => 0, 'pending_future' => 1],
            ],
            'a_surveiller' => [
                ['paid_on_time' => 4, 'paid_late' => 2, 'partial_overdue' => 2, 'unpaid_overdue' => 1, 'pending_future' => 1],
                ['paid_on_time' => 3, 'paid_late' => 3, 'partial_overdue' => 2, 'unpaid_overdue' => 1, 'pending_future' => 1],
                ['paid_on_time' => 5, 'paid_late' => 1, 'partial_overdue' => 2, 'unpaid_overdue' => 2, 'pending_future' => 0],
            ],
            'risque_retard' => [
                ['paid_on_time' => 2, 'paid_late' => 2, 'partial_overdue' => 2, 'unpaid_overdue' => 3, 'pending_future' => 1],
                ['paid_on_time' => 1, 'paid_late' => 2, 'partial_overdue' => 3, 'unpaid_overdue' => 4, 'pending_future' => 0],
                ['paid_on_time' => 3, 'paid_late' => 1, 'partial_overdue' => 2, 'unpaid_overdue' => 3, 'pending_future' => 1],
            ],
        ];

        $pattern = $patterns[$classKey][($sequence - 1) % count($patterns[$classKey])];
        $states = [];

        foreach (['paid_on_time', 'paid_late', 'partial_overdue', 'unpaid_overdue', 'pending_future'] as $state) {
            for ($i = 0; $i < $pattern[$state]; $i++) {
                $states[] = $state;
            }
        }

        $rotation = $sequence % count($states);
        return array_merge(array_slice($states, $rotation), array_slice($states, 0, $rotation));
    }

    private function issuedDaysAgo($state, $index, $sequence)
    {
        if ($state === 'pending_future') {
            return 4 + (($index + $sequence) % 12);
        }

        return 39 + (($index * 7) % 58) + (($sequence * 3) % 19);
    }

    private function paymentsForState($state, $total, $index, $sequence)
    {
        $seed = $this->seed($sequence, $index, 3);

        if ($state === 'paid_on_time') {
            if ($seed % 4 === 0) {
                $firstAmount = round($total * (0.35 + (($seed % 3) * 0.10)), 2);
                return [
                    [
                        'amount' => $firstAmount,
                        'offset_days' => -1 * (10 + ($seed % 9)),
                    ],
                    [
                        'amount' => round($total - $firstAmount, 2),
                        'offset_days' => -1 * (1 + ($seed % 5)),
                    ],
                ];
            }

            return [[
                'amount' => $total,
                'offset_days' => -1 * (1 + ($seed % 9)),
            ]];
        }

        if ($state === 'paid_late') {
            if ($seed % 3 === 0) {
                $firstAmount = round($total * (0.30 + (($seed % 4) * 0.08)), 2);
                return [
                    [
                        'amount' => $firstAmount,
                        'offset_days' => -1 * (2 + ($seed % 6)),
                    ],
                    [
                        'amount' => round($total - $firstAmount, 2),
                        'offset_days' => 4 + ($seed % 24),
                    ],
                ];
            }

            return [[
                'amount' => $total,
                'offset_days' => 2 + ($seed % 28),
            ]];
        }

        if ($state === 'partial_overdue') {
            $ratio = 0.18 + (($seed % 6) * 0.09);
            $firstAmount = round($total * $ratio, 2);

            if ($seed % 2 === 0) {
                $secondAmount = round($total * (0.08 + (($seed % 4) * 0.04)), 2);
                return [
                    [
                        'amount' => $firstAmount,
                        'offset_days' => 3 + ($seed % 15),
                    ],
                    [
                        'amount' => $secondAmount,
                        'offset_days' => 18 + ($seed % 18),
                    ],
                ];
            }

            return [[
                'amount' => $firstAmount,
                'offset_days' => 4 + ($seed % 24),
            ]];
        }

        if ($state === 'pending_future' && $seed % 5 === 0) {
            return [[
                'amount' => round($total * 0.25, 2),
                'offset_days' => -1 * (3 + ($seed % 8)),
            ]];
        }

        return [];
    }

    private function remindersForInvoice(array $spec, Carbon $dueDate)
    {
        if (!in_array($spec['state'], ['paid_late', 'partial_overdue', 'unpaid_overdue'])) {
            return [];
        }

        $reminders = [];
        $daysOverdue = Carbon::now()->startOfDay()->diffInDays($dueDate->copy()->startOfDay(), false) * -1;
        $lastPaymentOffset = empty($spec['payments']) ? null : max(array_column($spec['payments'], 'offset_days'));
        $reminderLimit = $lastPaymentOffset !== null && $lastPaymentOffset > 0
            ? min($daysOverdue, $lastPaymentOffset)
            : $daysOverdue;

        if ($reminderLimit <= 0) {
            return [];
        }

        $firstDate = $dueDate->copy()->addDays($spec['subtotal'] % 2 === 0 ? 1 : 2);
        if ($firstDate->isPast()) {
            $reminders[] = [
                'action' => 'payment_reminder_overdue',
                'details' => 'Relance SVM envoyée après dépassement de l échéance.',
                'date' => $firstDate,
            ];
        }

        $startDay = 5 + ($spec['subtotal'] % 3);
        for ($day = $startDay; $day <= $reminderLimit; $day += 5) {
            $date = $dueDate->copy()->addDays($day);
            if ($date->isFuture()) {
                continue;
            }

            if (($spec['subtotal'] + $day) % 11 === 0) {
                continue;
            }

            $reminders[] = [
                'action' => 'payment_reminder_overdue_repeat',
                'details' => sprintf('Relance SVM répétée après %d jours de retard.', $day),
                'date' => $date,
            ];
        }

        return $reminders;
    }

    private function seed($sequence, $index, $salt)
    {
        return (($sequence * 37) + ($index * 19) + ($salt * 11)) % 997;
    }

    private function classCabinetPrefix($classKey)
    {
        switch ($classKey) {
            case 'client_fidele':
                return 'Cabinet Fidélia';
            case 'client_regulier':
                return 'Centre Régulia';
            case 'a_surveiller':
                return 'Cabinet Vigilance';
            case 'risque_retard':
                return 'Clinique Retardia';
            default:
                return 'Cabinet SVM';
        }
    }

    private function invoiceReference($profileIndex, $invoiceIndex)
    {
        return sprintf('2026%06d', 900000 + (($profileIndex - 1) * self::INVOICES_PER_CABINET) + $invoiceIndex);
    }
}
