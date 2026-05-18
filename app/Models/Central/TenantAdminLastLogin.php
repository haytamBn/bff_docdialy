<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Central table: one row per tenant admin. Synced on tenant admin login.
 * Used by the cron project to send "admin inactive 15 days" email to care@docdialy.com.
 */
class TenantAdminLastLogin extends Model
{
    protected $connection;

    protected $table = 'tenant_admin_last_logins';

    protected $fillable = [
        'tenant_id',
        'cabinet_name',
        'admin_email',
        'admin_first_name',
        'admin_last_name',
        'last_login_at',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }
}
