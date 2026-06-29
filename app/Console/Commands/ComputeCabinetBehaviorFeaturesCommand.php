<?php

namespace App\Console\Commands;

use App\Services\CabinetBehavior\CabinetBehaviorFeatureService;
use Illuminate\Console\Command;

class ComputeCabinetBehaviorFeaturesCommand extends Command
{
    protected $signature = 'cabinets:compute-behavior-features';

    protected $description = 'Compute cabinet behavior features for rule-based and SVM classification';

    public function handle(CabinetBehaviorFeatureService $service)
    {
        $features = $service->computeForAllCabinets();

        $this->info(sprintf('Cabinet behavior features computed: %d cabinets.', count($features)));
    }
}
