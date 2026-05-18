<?php

namespace App\Models\Central;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Cabinet
 * @package App
 * @OA\Schema(
 *     schema="CabinetRequest",
 *     type="object",
 *     title="Cabinet Request",
 *     required={"name","city_id","domain","email"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="domain", type="string"),
 *         @OA\Property(property="website", type="string"),
 *         @OA\Property(property="fax", type="string"),
 *         @OA\Property(property="landline", type="string"),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="address", type="string"),
 *         @OA\Property(property="city_id", type="integer"),
 *         @OA\Property(property="apps_lang", type="string"),
 *         @OA\Property(property="cgu_date", type="integer"),
 *         @OA\Property(property="has_full_application_access", type="boolean"),
 *         @OA\Property(property="created_by", type="integer"),
 *         @OA\Property(property="salesman_id", type="integer"),
 *     }
 * )
 */
class Cabinet extends Model
{
    use SoftDeletes;

    protected $connection;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'email', 'name', 'fax', 'landline', 'mobile', 'website',
        'address', 'city_id', 'tenant_id', 'domain', 'apps_lang',
        'cgu_date', 'has_full_application_access', 'salesman_id', 'created_by'
    ];
    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'expiration_date',
        'city_name',
        'is_website_visible',
        'remaining_patients'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function city()
    {
        return $this->belongsTo('App\Models\Central\City')->withTrashed();
    }

    public function createdBy()
    {
        return $this->belongsTo('App\Models\Central\User', 'created_by');
    }

    public function salesman()
    {
        return $this->belongsTo('App\Models\Central\User', 'salesman_id');
    }

    public function subscription()
    {
        return $this->hasMany('App\Models\Central\Subscription');
    }

    public function getRemainingPatientsAttribute()
    {
        return $this->remainingPatients();
    }

    public function remainingPatients()
    {
        $subscription = Subscription::where([
            ['isActive', 1],
            ['cabinet_id', $this->id],
        ])->first();

        $remaining = null;

        if ($subscription) {
            $offer = Offer::firstWhere('id', $subscription->offer_id);

            if ($offer) {
                $remainingPatients = $offer->nbr_patients - $subscription->nbr_patients;
                $remaining = $remainingPatients <= 100 ? $remainingPatients : null;
            }
        }
        return $remaining;
    }

    public function getExpirationDateAttribute()
    {
        $expiredSubscription = $this->expiredSubscription();
        if ($expiredSubscription) {
            return $expiredSubscription->end_date;
        }
        return null;
    }

    public function expiredSubscription()
    {
        $now = Carbon::now();
        $slot_end_time = (int)$now->addDays(40)->getTimestamp();
        return Subscription::where('end_date', '<=', $slot_end_time)
            ->where([
                ['isActive', 1],
                ['cabinet_id', $this->id]
            ])->first();
    }

    public function getCityNameAttribute()
    {
        $city = City::firstWhere('id', $this->city_id);
        if ($city) {
            return $city->name;
        }
        return null;
    }

    public function getIsWebsiteVisibleAttribute(): bool
    {
        $firstDoctor = CentralDoctor::select('is_website_visible')->where('tenant_id', $this->tenant_id)->first();
        if ($firstDoctor) {
            return $firstDoctor->is_website_visible;
        }
        return true;
    }

    public function toArray()
    {
        $last_actif_cgu = Cgu::where('active', true)->orderBy('publication_date', 'desc')->first();
        $publication_date = $last_actif_cgu ? $last_actif_cgu->publication_date : null;

        return [
            'active' => $this->active ?? null,
            'address' => $this->address ?? null,
            'apps_lang' => $this->apps_lang ?? null,
            'cgu_date' => $this->cgu_date ?? null,
            'cgu_old_date' => $this->cgu_old_date ?? null,
            'city_id' => $this->city_id ?? null,
            'city_name' => $this->city_name ?? null,
            'created_at' => $this->created_at ? $this->created_at->format("Y-m-d\TH:i:s.u\Z") : null,
            'created_by' => $this->created_by,
            'deleted_at' => $this->deleted_at ? $this->deleted_at->format("Y-m-d\TH:i:s.u\Z") : null,
            'domain' => $this->domain ?? null,
            'email' => $this->email ?? null,
            'expiration_date' => $this->expiration_date ?? null,
            'fax' => $this->fax ?? null,
            'has_full_application_access' => $this->has_full_application_access ?? null,
            'id' => $this->id,
            'is_website_visible' => $this->is_website_visible ?? null,
            'landline' => $this->landline ?? null,
            'mobile' => $this->mobile ?? null,
            'name' => $this->name ?? null,
            'remaining_patients' => $this->remaining_patients ?? null,
            'salesman_id' => $this->salesman_id ?? null,
            'cgu_is_confirmed' => $this->cgu_date ? (bool)Carbon::parse($this->cgu_date)->gt(Carbon::parse($publication_date)) : false,
            'tenant_id' => $this->tenant_id ?? null,
            'updated_at' => $this->updated_at ? $this->updated_at->format("Y-m-d\TH:i:s.u\Z") : null,
            'website' => $this->website ?? null,
        ];
    }
}