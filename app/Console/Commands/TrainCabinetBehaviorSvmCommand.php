<?php

namespace App\Console\Commands;

use App\Models\Central\MLModel;
use App\Models\Central\ModelTrainingRun;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class TrainCabinetBehaviorSvmCommand extends Command
{
    protected $signature = 'cabinets:train-svm-model
        {--python= : Python binary to use}
        {--dataset= : Dataset CSV path}
        {--kernel=rbf : SVM kernel}
        {--c=1.0 : SVM C parameter}
        {--gamma=scale : SVM gamma parameter}';

    protected $description = 'Train the SVM model used to classify cabinet payment behavior';

    public function handle()
    {
        $python = $this->option('python') ?: env('SVM_PYTHON_BINARY', 'python3');
        $dataset = $this->option('dataset') ?: storage_path('app/svm/cabinet_behavior_dataset.csv');
        $script = base_path('ml/cabinet_behavior/train_svm.py');
        $version = Carbon::now()->format('YmdHis');
        $modelPath = storage_path("app/svm/models/cabinet_behavior_svm_{$version}.joblib");
        $metricsPath = storage_path("app/svm/models/cabinet_behavior_metrics_{$version}.json");

        if (!File::exists($dataset)) {
            $this->error("Dataset not found: {$dataset}");
            $this->line('Run: php artisan cabinets:compute-behavior-features');
            $this->line('Then: php artisan cabinets:export-svm-dataset');
            return 1;
        }

        $model = MLModel::create([
            'name' => 'Cabinet behavior SVM',
            'algorithm' => 'svm',
            'version' => $version,
            'model_path' => $modelPath,
            'parameters' => [
                'kernel' => $this->option('kernel'),
                'C' => (float) $this->option('c'),
                'gamma' => $this->option('gamma'),
            ],
            'is_active' => false,
        ]);

        $run = ModelTrainingRun::create([
            'ml_model_id' => $model->id,
            'status' => 'running',
            'started_at' => Carbon::now(),
        ]);

        $process = new Process([
            $python,
            $script,
            '--dataset',
            $dataset,
            '--model-output',
            $modelPath,
            '--metrics-output',
            $metricsPath,
            '--kernel',
            $this->option('kernel'),
            '--c',
            (string) $this->option('c'),
            '--gamma',
            $this->option('gamma'),
        ]);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            $run->update([
                'status' => 'failed',
                'error_message' => $process->getErrorOutput() ?: $process->getOutput(),
                'finished_at' => Carbon::now(),
            ]);

            $this->error('SVM training failed.');
            $this->line($process->getErrorOutput() ?: $process->getOutput());
            return 1;
        }

        $metrics = json_decode(File::get($metricsPath), true);
        if (!is_array($metrics)) {
            $run->update([
                'status' => 'failed',
                'error_message' => 'Metrics file could not be parsed.',
                'finished_at' => Carbon::now(),
            ]);

            $this->error('Metrics file could not be parsed.');
            return 1;
        }

        MLModel::where('algorithm', 'svm')->update(['is_active' => false]);
        $model->update([
            'is_active' => true,
            'trained_at' => Carbon::now(),
            'parameters' => $metrics['parameters'] ?? $model->parameters,
        ]);

        $run->update([
            'training_size' => $metrics['training_size'] ?? 0,
            'test_size' => $metrics['test_size'] ?? 0,
            'accuracy' => $metrics['accuracy'] ?? null,
            'precision_score' => $metrics['precision_score'] ?? null,
            'recall_score' => $metrics['recall_score'] ?? null,
            'f1_score' => $metrics['f1_score'] ?? null,
            'confusion_matrix' => [
                'labels' => $metrics['labels'] ?? [],
                'matrix' => $metrics['confusion_matrix'] ?? [],
            ],
            'status' => 'completed',
            'finished_at' => Carbon::now(),
        ]);

        $this->info('SVM model trained successfully.');
        $this->line("Model: {$modelPath}");
        $this->line(sprintf(
            'Accuracy: %.4f | Precision: %.4f | Recall: %.4f | F1: %.4f',
            $run->accuracy,
            $run->precision_score,
            $run->recall_score,
            $run->f1_score
        ));

        return 0;
    }
}
