<?php

namespace App\Console\Commands;

use App\Models\Central\CabinetBehaviorFeature;
use App\Models\Central\CabinetClassification;
use App\Models\Central\MLModel;
use App\Services\CabinetBehavior\CabinetBehaviorFeatureService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class ClassifyCabinetBehaviorCommand extends Command
{
    protected $signature = 'cabinets:classify-behavior
        {--python= : Python binary to use}
        {--source=svm : Classification source: svm or rule_based}';

    protected $description = 'Classify cabinet payment behavior using the active SVM model or rule-based fallback';

    private $headers = [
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
    ];

    public function handle(CabinetBehaviorFeatureService $featureService)
    {
        $featureService->computeForAllCabinets();

        if ($this->option('source') === 'rule_based') {
            return $this->classifyWithRuleBased();
        }

        $model = MLModel::where('algorithm', 'svm')->where('is_active', true)->latest('trained_at')->first();
        if (!$model || !$model->model_path || !File::exists($model->model_path)) {
            $this->warn('No active SVM model found. Falling back to rule-based classification.');
            return $this->classifyWithRuleBased();
        }

        $featuresPath = storage_path('app/svm/prediction_features.csv');
        $predictionsPath = storage_path('app/svm/predictions.csv');
        $this->exportPredictionFeatures($featuresPath);

        $python = $this->option('python') ?: env('SVM_PYTHON_BINARY', 'python3');
        $script = base_path('ml/cabinet_behavior/predict_svm.py');

        $process = new Process([
            $python,
            $script,
            '--features',
            $featuresPath,
            '--model',
            $model->model_path,
            '--output',
            $predictionsPath,
        ]);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->error('SVM prediction failed.');
            $this->line($process->getErrorOutput() ?: $process->getOutput());
            return 1;
        }

        $count = $this->importPredictions($predictionsPath, $model);
        $this->info("SVM classifications stored: {$count} cabinets.");
        return 0;
    }

    private function classifyWithRuleBased()
    {
        $count = 0;
        foreach (CabinetBehaviorFeature::all() as $feature) {
            if (!$feature->rule_based_classification) {
                continue;
            }

            CabinetClassification::create([
                'cabinet_id' => $feature->cabinet_id,
                'predicted_class' => $feature->rule_based_classification,
                'confidence_score' => null,
                'probabilities' => null,
                'classification_source' => 'rule_based',
                'classified_at' => Carbon::now(),
            ]);
            $count++;
        }

        $this->info("Rule-based classifications stored: {$count} cabinets.");
        return 0;
    }

    private function exportPredictionFeatures($path)
    {
        File::ensureDirectoryExists(dirname($path));
        $handle = fopen($path, 'w');
        fputcsv($handle, $this->headers);

        foreach (CabinetBehaviorFeature::orderBy('cabinet_id')->get() as $feature) {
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
            ]);
        }

        fclose($handle);
    }

    private function importPredictions($path, MLModel $model)
    {
        $handle = fopen($path, 'r');
        $headers = fgetcsv($handle);
        $count = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($headers, $row);
            CabinetClassification::create([
                'cabinet_id' => $data['cabinet_id'],
                'ml_model_id' => $model->id,
                'predicted_class' => $data['predicted_class'],
                'confidence_score' => $data['confidence_score'] !== '' ? (float) $data['confidence_score'] : null,
                'probabilities' => $data['probabilities'] ? json_decode($data['probabilities'], true) : null,
                'classification_source' => 'svm',
                'classified_at' => Carbon::now(),
            ]);
            $count++;
        }

        fclose($handle);
        return $count;
    }
}
