<?php

namespace App\Console\Commands;

use App\Models\Central\CabinetBehaviorFeature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportCabinetBehaviorDatasetCommand extends Command
{
    protected $signature = 'cabinets:export-svm-dataset {--path= : Custom CSV output path}';

    protected $description = 'Export labelled cabinet behavior features to a CSV dataset for SVM training';

    public function handle()
    {
        $path = $this->option('path') ?: storage_path('app/svm/cabinet_behavior_dataset.csv');
        File::ensureDirectoryExists(dirname($path));

        $features = CabinetBehaviorFeature::whereNotNull('training_label')
            ->whereHas('cabinet', function ($query) {
                $query->where('domain', 'like', 'svm-demo-%-varie-%');
            })
            ->orderBy('training_label')
            ->orderBy('cabinet_id')
            ->get();

        if ($features->isEmpty()) {
            $this->warn('No labelled cabinet behavior features found. Run the SVM seeder and cabinets:compute-behavior-features first.');
            return 1;
        }

        $handle = fopen($path, 'w');
        fputcsv($handle, $this->headers());

        foreach ($features as $feature) {
            fputcsv($handle, [
                $feature->cabinet_id,
                $feature->total_invoices,
                $feature->paid_invoices,
                $feature->overdue_invoices,
                $feature->total_invoiced_amount,
                $feature->total_paid_amount,
                $feature->unpaid_amount,
                $feature->on_time_payment_rate,
                $feature->average_payment_delay_days,
                $feature->max_payment_delay_days,
                $feature->reminder_count,
                $feature->overdue_rate,
                $feature->payment_completion_rate,
                $feature->training_label,
            ]);
        }

        fclose($handle);

        $this->info(sprintf('SVM dataset exported: %s rows to %s', $features->count(), $path));
        return 0;
    }

    private function headers()
    {
        return [
            'cabinet_id',
            'total_invoices',
            'paid_invoices',
            'overdue_invoices',
            'total_invoiced_amount',
            'total_paid_amount',
            'unpaid_amount',
            'on_time_payment_rate',
            'average_payment_delay_days',
            'max_payment_delay_days',
            'reminder_count',
            'overdue_rate',
            'payment_completion_rate',
            'label',
        ];
    }
}
