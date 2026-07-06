<?php

use App\Models\Central\Cabinet;
use App\Models\Central\Invoice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FixSvmDemoCabinetNamesAndInvoiceReferencesSeeder extends Seeder
{
    public function run()
    {
        $updatedCabinets = 0;
        $updatedInvoices = 0;

        DB::transaction(function () use (&$updatedCabinets, &$updatedInvoices) {
            $cabinets = Cabinet::where('domain', 'like', 'svm-demo%')
                ->orderBy('id')
                ->get();

            foreach ($cabinets as $cabinet) {
                $parsed = $this->parseCabinetDomain($cabinet->domain);

                if (!$parsed) {
                    continue;
                }

                $newName = sprintf(
                    '%s %s %02d',
                    $this->classCabinetPrefix($parsed['class_key']),
                    $parsed['series'],
                    $parsed['sequence']
                );
                $newEmail = sprintf(
                    '%s.%s.%02d@docdialy.test',
                    str_replace('_', '.', $parsed['class_key']),
                    $parsed['email_series'],
                    $parsed['sequence']
                );

                if ($cabinet->name !== $newName || $cabinet->email !== $newEmail) {
                    $cabinet->name = $newName;
                    $cabinet->email = $newEmail;
                    $cabinet->save();
                    $updatedCabinets++;
                }
            }

            $invoices = Invoice::where('reference', 'like', 'SVM-DEMO%')
                ->orderBy('created_at')
                ->orderBy('cabinet_id')
                ->orderBy('id')
                ->get();

            foreach ($invoices as $index => $invoice) {
                $newReference = $this->invoiceReference($index + 1);

                if ($invoice->reference !== $newReference) {
                    $invoice->reference = $newReference;
                    $invoice->save();
                    $updatedInvoices++;
                }
            }
        });

        $this->command->info("SVM demo data fixed: {$updatedCabinets} cabinets renamed, {$updatedInvoices} invoice references updated.");
    }

    private function parseCabinetDomain($domain)
    {
        if (!preg_match('/^svm-demo-(client-fidele|client-regulier|a-surveiller|risque-retard)(?:-varie)?-(\d{2})$/', $domain, $matches)) {
            return null;
        }

        $classKey = str_replace('-', '_', $matches[1]);
        $isVariant = strpos($domain, '-varie-') !== false;

        return [
            'class_key' => $classKey,
            'series' => $isVariant ? 'Série B' : 'Série A',
            'email_series' => $isVariant ? 'serie.b' : 'serie.a',
            'sequence' => (int) $matches[2],
        ];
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
                return 'Cabinet Démo';
        }
    }

    private function invoiceReference($sequence)
    {
        return sprintf('2026%06d', 900000 + $sequence);
    }
}
