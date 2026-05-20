<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceLine;
use App\Models\Central\Payment;
use App\Models\Central\InvoiceHistory;
use App\Models\Central\Cabinet;
use App\Models\Central\Offer;
use App\Models\Central\Pack;
use Carbon\Carbon;

class InvoicesShowcaseSeeder extends Seeder
{
    public function run()
    {
        // Truncate invoices and related tables for clean testing state
        DB::statement('TRUNCATE invoices CASCADE');

        // Retrieve or create some Cabinets
        $cabinets = Cabinet::all();
        if ($cabinets->isEmpty()) {
            $cabsData = [
                ['name' => 'Cabinet Agdal', 'email' => 'agdal@docdialy.com', 'domain' => 'agdal'],
                ['name' => 'Cabinet Bourgogne', 'email' => 'bourgogne@docdialy.com', 'domain' => 'bourgogne'],
                ['name' => 'Riri Lab', 'email' => 'riri.lab@gmail.com', 'domain' => 'ririlab'],
                ['name' => 'Clinique du Centre', 'email' => 'centre@docdialy.com', 'domain' => 'centre']
            ];
            foreach ($cabsData as $d) {
                Cabinet::create([
                    'city_id' => 1,
                    'name' => $d['name'],
                    'domain' => $d['domain'],
                    'email' => $d['email'],
                    'address' => 'Rabat, Maroc',
                    'mobile' => '+212666000111',
                    'landline' => '+212537000111'
                ]);
            }
            $cabinets = Cabinet::all();
        }

        // Retrieve or create Offers
        $offerNormal = Offer::where('name', 'packnormal')->first();
        if (!$offerNormal) {
            $offerNormal = Offer::create([
                'name' => 'packnormal',
                'nbr_patients' => 50,
                'nbr_minutes_teleconsultation' => 30,
                'nbr_users' => 4,
                'storage_size' => 5,
                'active' => true,
                'customized' => false
            ]);
        }

        $offerPro = Offer::where('name', 'packpro')->first();
        if (!$offerPro) {
            $offerPro = Offer::create([
                'name' => 'packpro',
                'nbr_patients' => 200,
                'nbr_minutes_teleconsultation' => 120,
                'nbr_users' => 10,
                'storage_size' => 20,
                'active' => true,
                'customized' => false
            ]);
        }

        $offerPremium = Offer::where('name', 'packpremium')->first();
        if (!$offerPremium) {
            $offerPremium = Offer::create([
                'name' => 'packpremium',
                'nbr_patients' => 1000,
                'nbr_minutes_teleconsultation' => 600,
                'nbr_users' => 25,
                'storage_size' => 100,
                'active' => true,
                'customized' => false
            ]);
        }

        // Retrieve or create Packs
        $pack500 = Pack::where('name', 'Pack SMS 500')->first();
        if (!$pack500) {
            $pack500 = Pack::create([
                'name' => 'Pack SMS 500',
                'unit' => 'sms',
                'pack_limit' => 500,
                'price' => 300,
                'pack_object_id' => 1,
                'active' => true
            ]);
        }

        $pack1000 = Pack::where('name', 'Pack SMS 1000')->first();
        if (!$pack1000) {
            $pack1000 = Pack::create([
                'name' => 'Pack SMS 1000',
                'unit' => 'sms',
                'pack_limit' => 1000,
                'price' => 500,
                'pack_object_id' => 1,
                'active' => true
            ]);
        }

        // Generate showcase invoices
        $invoiceSpecs = [
            // Paid Invoice (past date)
            [
                'status' => 'paid',
                'days_ago' => 60,
                'offer' => $offerNormal,
                'pack' => null,
                'discount' => 0,
                'subtotal' => 2400,
                'devise' => 'MAD',
                'payment_needed' => 2880, // Subtotal + 20% VAT
                'payments' => [
                    ['amount' => 2880, 'method' => 'bank_transfer', 'ref' => 'TRF-982173', 'days_ago' => 58]
                ]
            ],
            // Overdue Invoice (past due_date, unpaid)
            [
                'status' => 'overdue',
                'days_ago' => 45,
                'offer' => $offerPro,
                'pack' => null,
                'discount' => 0,
                'subtotal' => 4800,
                'devise' => 'MAD',
                'payment_needed' => 5760,
                'payments' => []
            ],
            // Partially Paid Invoice
            [
                'status' => 'partially_paid',
                'days_ago' => 15,
                'offer' => $offerPro,
                'pack' => $pack500,
                'discount' => 500,
                'subtotal' => 5100, // 4800 + 300
                'devise' => 'MAD',
                'payment_needed' => 5520, // (5100-500) * 1.2
                'payments' => [
                    ['amount' => 3000, 'method' => 'cash_payment', 'ref' => 'CSH-0912', 'days_ago' => 10]
                ]
            ],
            // Pending Invoice (due in future)
            [
                'status' => 'pending',
                'days_ago' => 5,
                'offer' => $offerPremium,
                'pack' => $pack1000,
                'discount' => 1000,
                'subtotal' => 10500, // 10000 + 500
                'devise' => 'MAD',
                'payment_needed' => 11400, // (10500-1000) * 1.2
                'payments' => []
            ],
            // Another Paid Invoice with multi payments
            [
                'status' => 'paid',
                'days_ago' => 35,
                'offer' => $offerNormal,
                'pack' => null,
                'discount' => 0,
                'subtotal' => 2400,
                'devise' => 'MAD',
                'payment_needed' => 2880,
                'payments' => [
                    ['amount' => 1000, 'method' => 'bank_card', 'ref' => 'CRD-1102', 'days_ago' => 34],
                    ['amount' => 1880, 'method' => 'bank_check', 'ref' => 'CHK-5621', 'days_ago' => 30]
                ]
            ],
            // Overdue with partial payment
            [
                'status' => 'overdue',
                'days_ago' => 50,
                'offer' => $offerNormal,
                'pack' => null,
                'discount' => 200,
                'subtotal' => 2400,
                'devise' => 'MAD',
                'payment_needed' => 2640,
                'payments' => [
                    ['amount' => 1000, 'method' => 'cash_payment', 'ref' => 'CSH-4451', 'days_ago' => 45]
                ]
            ]
        ];

        // Loop and multiply to generate ~24 invoices
        $count = 0;
        foreach ($cabinets as $cabinet) {
            foreach ($invoiceSpecs as $spec) {
                $invoiceDate = Carbon::now()->subDays($spec['days_ago']);
                $dueDate = (clone $invoiceDate)->addDays(30);

                // Create base invoice
                $invoice = new Invoice();
                $invoice->cabinet_id = $cabinet->id;
                $invoice->reference = $invoiceDate->format('Ymd') . '-' . $cabinet->id . '-' . rand(100000, 999999);
                $invoice->status = $spec['status'];
                $invoice->subtotal = $spec['subtotal'];
                $invoice->discount = $spec['discount'];
                $invoice->total_tax = ($spec['subtotal'] - $spec['discount']) * 0.20;
                $invoice->total = ($spec['subtotal'] - $spec['discount']) * 1.20;
                $invoice->due_date = $dueDate->toDateString();

                $invoice->save();

                // Make sure created_at is matching days_ago
                DB::table('invoices')->where('id', $invoice->id)->update([
                    'created_at' => $invoiceDate,
                    'updated_at' => $invoiceDate
                ]);

                // Create Offer line
                if (isset($spec['offer']) && $spec['offer'] !== null) {
                    $offer = $spec['offer'];
                    InvoiceLine::create([
                        'invoice_id' => $invoice->id,
                        'category' => 'offer',
                        'product_id' => $offer->id,
                        'price' => $spec['subtotal'] - ($spec['pack'] !== null ? $spec['pack']->price : 0),
                        'duration' => 6
                    ]);
                }

                // Create Pack line
                if (isset($spec['pack']) && $spec['pack'] !== null) {
                    $pack = $spec['pack'];
                    InvoiceLine::create([
                        'invoice_id' => $invoice->id,
                        'category' => 'pack',
                        'product_id' => $pack->id,
                        'price' => $pack->price,
                        'duration' => 1
                    ]);
                }

                // Create Payments
                foreach ($spec['payments'] as $paySpec) {
                    $payDate = Carbon::now()->subDays($paySpec['days_ago']);
                    $payment = new Payment();
                    $payment->invoice_id = $invoice->id;
                    $payment->amount = $paySpec['amount'];
                    $payment->payment_date = $payDate->toDateString();
                    $payment->payment_method = $paySpec['method'];
                    $payment->transaction_reference = $paySpec['ref'];
                    $payment->comment = 'Paiement de démonstration.';
                    $payment->save();

                    // Set created_at for payments
                    DB::table('payments')->where('id', $payment->id)->update([
                        'created_at' => $payDate,
                        'updated_at' => $payDate
                    ]);

                    // Add history logs
                    InvoiceHistory::create([
                        'invoice_id' => $invoice->id,
                        'action' => 'payment_received',
                        'details' => "Paiement de {$paySpec['amount']} MAD reçu via " . $paySpec['method']
                    ]);
                }

                // Log base creation history
                InvoiceHistory::create([
                    'invoice_id' => $invoice->id,
                    'action' => 'created',
                    'details' => "Facture générée automatiquement."
                ]);

                $count++;
            }
        }

        $this->command->info("Successfully seeded {$count} invoices across all cabinets.");
    }
}
