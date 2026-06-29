<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\CreateTenantCommand::class,
        Commands\SyncTenantAdminLastLoginsCommand::class,
        Commands\CheckOverdueInvoicesCommand::class,
        Commands\SendUnpaidInvoicesReportCommand::class,
        Commands\SendInvoicePaymentRemindersCommand::class,
        Commands\ComputeCabinetBehaviorFeaturesCommand::class,
        Commands\ExportCabinetBehaviorDatasetCommand::class,
        Commands\TrainCabinetBehaviorSvmCommand::class,
        Commands\ClassifyCabinetBehaviorCommand::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('invoices:check-overdue')->daily();
        $schedule->command('invoices:send-payment-reminders')->daily();
        $schedule->command('cabinets:compute-behavior-features')->daily();
        $schedule->command('invoices:send-unpaid-report')->monthly();
    }

    /**
     * Register the Closure based commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        require base_path('routes/console.php');
    }
}
