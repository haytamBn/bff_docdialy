<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Coupon
 * @package App
 * @OA\Schema(
 *     schema="CouponRequest",
 *     type="object",
 *     title="Coupon Request",
 *     required={"code","type","limit","value","start_date","end_date"},
 *     properties={
 *         @OA\Property(property="code", type="string"),
 *         @OA\Property(property="type", type="string", enum={"percentage","amount"}),
 *         @OA\Property(property="limit", type="integer"),
 *         @OA\Property(property="counter", type="integer"),
 *         @OA\Property(property="value", type="float"),
 *         @OA\Property(property="start_date", type="integer"),
 *         @OA\Property(property="end_date", type="integer"),
 *         @OA\Property(property="string", type="description")
 *     }
 * )
 */
class Coupon extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable =
        [
            'code', 'type', 'limit',
            'counter',
            'value',
            'start_date',
            'end_date',
            'description'
        ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * Set active state for the offer record.
     */
    public function toggleActivate(bool $value): void
    {
        $this->active = $value;
        $this->save();
    }

    /**
     * Get the bill histories associated with the coupon.
     */
    public function billHistories(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BillsHistory::class);
    }

    /**
     * Get the invoices associated with the coupon.
     */
    public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get affected cabinets with unique emails for the coupon.
     *
     * @return array
     */
    public function getAffectedCabinets(): array
    {
        $billHistories = $this->billHistories;
        $invoices = $this->invoices;

        $affected_cabinets = [];

        foreach ($billHistories as $billHistory) {
            if ($billHistory->cabinet) {
                $this->addToAffectedCabinets($billHistory->cabinet, $affected_cabinets);
            }

        }

        foreach ($invoices as $invoice) {
            if ($invoice->cabinet) {
                $this->addToAffectedCabinets($invoice->cabinet, $affected_cabinets);
            }
        }

        return $affected_cabinets;
    }

    /**
     * Add a cabinet to the affected cabinets array if its email is unique.
     *
     * @param Cabinet $cabinet
     * @param array $affectedCabinets
     * @return void
     */
    private function addToAffectedCabinets(Cabinet $cabinet, &$affected_cabinets): void
    {
        if ($cabinet->name && $cabinet->email) {
            $email = $cabinet->email;
            if (!in_array($email, array_column($affected_cabinets, 'email'), true)) {
                $affected_cabinets[] = [
                    'name' => $cabinet->name,
                    'email' => $email,
                ];
            }
        }
    }
}
