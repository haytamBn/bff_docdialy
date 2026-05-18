<?php

namespace App\Console\Commands;

use App\Models\Central\Cabinet;
use App\Models\Central\TenantAdminLastLogin;
use App\User;
use Illuminate\Console\Command;

/**
 * One-off or on-demand: sync tenant_admin_last_logins from current tenant admin users.
 * Run after deployment to populate central table for existing admins.
 */
class SyncTenantAdminLastLoginsCommand extends Command
{
    protected $signature = 'app:sync-tenant-admin-last-logins';

    protected $description = 'Sync tenant admin users (role ADMIN) to central tenant_admin_last_logins table';

    public function handle(): int
    {
        $tenants = \Tenancy::all();

        foreach ($tenants as $tenant) {
            $cabinetName = Cabinet::where('tenant_id', $tenant->id)->value('name');

            $tenant->run(function () use ($tenant, $cabinetName) {
                $admins = User::role('ADMIN')->get();

                foreach ($admins as $admin) {
                    TenantAdminLastLogin::updateOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'admin_email' => $admin->email,
                        ],
                        [
                            'cabinet_name' => $cabinetName,
                            'admin_first_name' => $admin->first_name ?? null,
                            'admin_last_name' => $admin->last_name ?? null,
                            'last_login_at' => $admin->last_login_at ?? null,
                        ]
                    );
                }
            });
        }

        $this->info('Synced tenant admin last logins to central table.');

        return 0;
    }
}
