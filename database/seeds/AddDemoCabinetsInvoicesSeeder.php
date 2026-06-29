<?php

use App\Models\Central\Cabinet;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceHistory;
use App\Models\Central\InvoiceLine;
use App\Models\Central\Offer;
use App\Models\Central\Payment;
use App\Models\Central\PaymentAttachment;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AddDemoCabinetsInvoicesSeeder extends Seeder
{
    public function run()
    {
        $offer = $this->demoOffer();
        $createdCabinets = 0;
        $createdInvoices = 0;
        $createdPayments = 0;

        DB::transaction(function () use ($offer, &$createdCabinets, &$createdInvoices, &$createdPayments) {
            foreach ($this->cabinetProfiles() as $profileIndex => $profile) {
                $cabinet = Cabinet::firstOrCreate(
                    ['domain' => $profile['domain']],
                    [
                        'name' => $profile['name'],
                        'email' => $profile['email'],
                        'mobile' => $profile['mobile'],
                        'landline' => $profile['landline'],
                        'address' => $profile['address'],
                        'city_id' => $profile['city_id'],
                        'active' => true,
                        'has_full_application_access' => true,
                    ]
                );

                if ($cabinet->wasRecentlyCreated) {
                    $createdCabinets++;
                }

                foreach ($profile['invoices'] as $invoiceIndex => $spec) {
                    $reference = sprintf(
                        'DEMO-%s-%02d',
                        strtoupper($profile['domain']),
                        $invoiceIndex + 1
                    );

                    if (Invoice::where('reference', $reference)->exists()) {
                        continue;
                    }

                    $invoiceDate = Carbon::now()->subDays($spec['days_ago']);
                    $dueDate = Carbon::now()->addDays($spec['due_in_days']);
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
                        'duration' => $spec['duration'],
                    ]);

                    InvoiceHistory::create([
                        'invoice_id' => $invoice->id,
                        'action' => 'created',
                        'details' => 'Facture de démonstration ajoutée sans modifier les données existantes.',
                    ]);

                    foreach ($spec['payments'] as $paymentIndex => $paymentSpec) {
                        $paymentDate = Carbon::now()->subDays($paymentSpec['days_ago']);
                        $payment = Payment::create([
                            'invoice_id' => $invoice->id,
                            'amount' => $paymentSpec['amount'],
                            'payment_date' => $paymentDate->toDateString(),
                            'payment_method' => $paymentSpec['method'],
                            'transaction_reference' => $paymentSpec['reference'],
                            'comment' => 'Paiement de démonstration pour enrichir le tableau de bord.',
                        ]);

                        DB::table('payments')->where('id', $payment->id)->update([
                            'created_at' => $paymentDate,
                            'updated_at' => $paymentDate,
                        ]);

                        InvoiceHistory::create([
                            'invoice_id' => $invoice->id,
                            'action' => 'payment_received',
                            'details' => sprintf(
                                'Paiement de %.2f MAD reçu via %s.',
                                $paymentSpec['amount'],
                                $paymentSpec['method']
                            ),
                        ]);

                        if ($paymentSpec['attachment']) {
                            PaymentAttachment::create([
                                'payment_id' => $payment->id,
                                'file_name' => sprintf('recu-%s-%02d.pdf', strtolower($profile['domain']), $paymentIndex + 1),
                                'file_path' => 'demo/payment-attachments',
                                'file_type' => 'pdf',
                                'mime_type' => 'application/pdf',
                                'file_size' => 184320,
                                'public_url' => '/storage/demo/payment-attachments/recu-demo.pdf',
                            ]);
                        }

                        $createdPayments++;
                    }

                    foreach ($spec['reminders'] as $reminder) {
                        InvoiceHistory::create([
                            'invoice_id' => $invoice->id,
                            'action' => $reminder['action'],
                            'details' => $reminder['details'],
                            'created_at' => Carbon::now()->subDays($reminder['days_ago']),
                            'updated_at' => Carbon::now()->subDays($reminder['days_ago']),
                        ]);
                    }

                    $invoice->refresh();
                    app(\App\Observers\PaymentObserver::class)->saved(new Payment([
                        'invoice_id' => $invoice->id,
                    ]));

                    $createdInvoices++;
                }
            }
        });

        $this->command->info("Demo data added: {$createdCabinets} cabinets, {$createdInvoices} invoices, {$createdPayments} payments.");
    }

    private function demoOffer()
    {
        return Offer::firstOrCreate(
            ['name' => 'Pack Demo Cabinet'],
            [
                'nbr_patients' => 250,
                'nbr_users' => 8,
                'storage_size' => 20,
                'active' => true,
                'customized' => false,
            ]
        );
    }

    private function cabinetProfiles()
    {
        return [
            [
                'name' => 'Cabinet Atlas Santé',
                'domain' => 'demo-atlas-sante',
                'email' => 'atlas.sante.demo@docdialy.test',
                'mobile' => '+212661100201',
                'landline' => '+212537100201',
                'address' => 'Avenue Annakhil, Hay Riad, Rabat',
                'city_id' => 1,
                'invoices' => $this->loyalInvoices(),
            ],
            [
                'name' => 'Centre Médical Al Amal',
                'domain' => 'demo-al-amal',
                'email' => 'al.amal.demo@docdialy.test',
                'mobile' => '+212661100202',
                'landline' => '+212522100202',
                'address' => 'Boulevard Zerktouni, Casablanca',
                'city_id' => 1,
                'invoices' => $this->watchInvoices(),
            ],
            [
                'name' => 'Clinique Les Orangers',
                'domain' => 'demo-les-orangers',
                'email' => 'orangers.demo@docdialy.test',
                'mobile' => '+212661100203',
                'landline' => '+212537100203',
                'address' => 'Quartier Agdal, Rabat',
                'city_id' => 1,
                'invoices' => $this->riskInvoices(),
            ],
            [
                'name' => 'Cabinet Médical Anfa',
                'domain' => 'demo-anfa-medical',
                'email' => 'anfa.demo@docdialy.test',
                'mobile' => '+212661100204',
                'landline' => '+212522100204',
                'address' => 'Rue d\'Anfa, Casablanca',
                'city_id' => 1,
                'invoices' => $this->regularInvoices(),
            ],
            [
                'name' => 'Centre Santé Izdihar',
                'domain' => 'demo-izdihar-sante',
                'email' => 'izdihar.demo@docdialy.test',
                'mobile' => '+212661100205',
                'landline' => '+212524100205',
                'address' => 'Avenue Abdelkrim El Khattabi, Marrakech',
                'city_id' => 1,
                'invoices' => $this->mixedInvoices(),
            ],
        ];
    }

    private function loyalInvoices()
    {
        return [
            $this->invoiceSpec(115, -85, 3600, 0, 'bank_transfer', [['amount' => 4320, 'days_ago' => 82, 'method' => 'bank_transfer', 'reference' => 'VIR-ATLAS-001', 'attachment' => true]], []),
            $this->invoiceSpec(78, -48, 4200, 200, 'bank_card', [['amount' => 4800, 'days_ago' => 45, 'method' => 'bank_card', 'reference' => 'CB-ATLAS-002', 'attachment' => false]], []),
            $this->invoiceSpec(33, -3, 3000, 0, 'bank_transfer', [['amount' => 3600, 'days_ago' => 2, 'method' => 'bank_transfer', 'reference' => 'VIR-ATLAS-003', 'attachment' => true]], []),
            $this->invoiceSpec(8, 22, 5200, 300, 'bank_transfer', [], []),
        ];
    }

    private function watchInvoices()
    {
        return [
            $this->invoiceSpec(95, -65, 3800, 0, 'bank_check', [['amount' => 4560, 'days_ago' => 54, 'method' => 'bank_check', 'reference' => 'CHK-AMAL-001', 'attachment' => true]], []),
            $this->invoiceSpec(50, -20, 4500, 0, 'cash_payment', [['amount' => 2500, 'days_ago' => 10, 'method' => 'cash_payment', 'reference' => 'CSH-AMAL-002', 'attachment' => false]], [
                ['action' => 'payment_reminder_overdue', 'days_ago' => 18, 'details' => 'Relance envoyée après dépassement de l\'échéance.'],
            ]),
            $this->invoiceSpec(18, 12, 2800, 0, 'bank_transfer', [], []),
            $this->invoiceSpec(4, 26, 6100, 500, 'bank_transfer', [], []),
        ];
    }

    private function riskInvoices()
    {
        return [
            $this->invoiceSpec(120, -90, 5200, 0, 'bank_transfer', [], [
                ['action' => 'payment_reminder_overdue', 'days_ago' => 88, 'details' => 'Première relance envoyée au cabinet.'],
                ['action' => 'payment_reminder_overdue_repeat', 'days_ago' => 83, 'details' => 'Relance répétée après retard persistant.'],
            ]),
            $this->invoiceSpec(72, -42, 4700, 100, 'bank_check', [['amount' => 1200, 'days_ago' => 35, 'method' => 'bank_check', 'reference' => 'CHK-ORG-001', 'attachment' => true]], [
                ['action' => 'payment_reminder_overdue', 'days_ago' => 40, 'details' => 'Relance envoyée pour facture partiellement réglée.'],
                ['action' => 'payment_reminder_overdue_repeat', 'days_ago' => 35, 'details' => 'Relance répétée après cinq jours de retard.'],
            ]),
            $this->invoiceSpec(34, -4, 3900, 0, 'bank_transfer', [], [
                ['action' => 'payment_reminder_overdue', 'days_ago' => 3, 'details' => 'Relance envoyée après échéance.'],
            ]),
            $this->invoiceSpec(6, 5, 3200, 0, 'bank_card', [], [
                ['action' => 'payment_reminder_before_due', 'days_ago' => 0, 'details' => 'Rappel envoyé cinq jours avant échéance.'],
            ]),
        ];
    }

    private function regularInvoices()
    {
        return [
            $this->invoiceSpec(101, -71, 3300, 0, 'bank_transfer', [['amount' => 3960, 'days_ago' => 68, 'method' => 'bank_transfer', 'reference' => 'VIR-ANFA-001', 'attachment' => false]], []),
            $this->invoiceSpec(61, -31, 5300, 300, 'bank_card', [['amount' => 6000, 'days_ago' => 29, 'method' => 'bank_card', 'reference' => 'CB-ANFA-002', 'attachment' => true]], []),
            $this->invoiceSpec(21, 9, 4600, 0, 'bank_transfer', [], []),
            $this->invoiceSpec(2, 28, 2500, 0, 'cash_payment', [], []),
        ];
    }

    private function mixedInvoices()
    {
        return [
            $this->invoiceSpec(88, -58, 2900, 0, 'bank_transfer', [['amount' => 3480, 'days_ago' => 56, 'method' => 'bank_transfer', 'reference' => 'VIR-IZD-001', 'attachment' => true]], []),
            $this->invoiceSpec(59, -29, 6200, 800, 'bank_check', [['amount' => 2200, 'days_ago' => 25, 'method' => 'bank_check', 'reference' => 'CHK-IZD-002', 'attachment' => false]], []),
            $this->invoiceSpec(27, 3, 3700, 0, 'bank_transfer', [], [
                ['action' => 'payment_reminder_before_due', 'days_ago' => 2, 'details' => 'Rappel envoyé avant échéance.'],
            ]),
            $this->invoiceSpec(12, 18, 4100, 200, 'bank_card', [], []),
        ];
    }

    private function invoiceSpec($daysAgo, $dueInDays, $subtotal, $discount, $paymentType, array $payments, array $reminders)
    {
        return [
            'days_ago' => $daysAgo,
            'due_in_days' => $dueInDays,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'duration' => 6,
            'payment_type' => $paymentType,
            'payments' => $payments,
            'reminders' => $reminders,
        ];
    }
}
