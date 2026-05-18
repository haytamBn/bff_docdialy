<?php

namespace App;

use App\Models\Central\CareAct;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Config Care Act
 * @package App
 * @OA\Schema(
 *     schema="ConfigCareActRequest",
 *     type="object",
 *     title="Config Care Act Request",
 *     required={"doctor_id", "care_act_id", "source"},
 *     properties={
 *         @OA\Property(property="source", type="string"),
 *         @OA\Property(property="doctor_id", type="integer"),
 *         @OA\Property(property="care_act_id", type="integer"),
 *     }
 * )
 */
class ConfigCustomCareAct extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'doctor_id', 'care_act_id', 'source'
    ];

    public function doctor()
    {
        return $this->belongsTo('App\User');
    }

    public function toArray(): array
    {
        if ($this->source === 'tenant') {
            $care_act = CustomCareAct::find($this->care_act_id);
        } else {
            $care_act = CareAct::find($this->care_act_id);
        }
        return [
            'id' => $this->id,
            'doctor' => $this->doctor_id,
            'source' => $this->source,
            'care_act' => $this->careActToArray($care_act),
        ];
    }

    public function careActToArray($care_act): array
    {
        return [
            'id' => $care_act->id ?? null,
            'name' => $care_act->name ?? null,
            'code' => $care_act->code ?? null,
        ];
    }
}
