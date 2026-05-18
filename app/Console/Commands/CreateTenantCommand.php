<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Stancl\Tenancy\Tenant;

class CreateTenantCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'create:tenant {cabinet}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create Cabinet Tenant';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $cabinet=$this->argument('cabinet');

        $tenant = Tenant::new()
            ->withDomains([$cabinet])
            ->withData(['plan' => 'free'])
            ->save();
        \Artisan::call('tenants:migrate', [
            '--tenants' => [$tenant->id]
        ]);

        $this->display($tenant);



    }

    /**
     * Display created tenant.
     *
     * @param array $tenant
     * @return void
     */
    private function display(Tenant $tenant) : void
    {
        $headers = ['ID', 'DOMAIN'];

        $fields = [
            'ID' => $tenant->id,
            'DOMAIN' => implode( ", ", $tenant->domains )
        ];

        $this->info('Tenant created');
        $this->table($headers, [$fields]);
    }
}
