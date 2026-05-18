<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class OnboardingGroup
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="OnboardingGroupRequest",
 *     type="object",
 *     title="Onboarding Group Request",
 *     properties={
 *         @OA\Property(property="lang", type="string"),
 *         @OA\Property(property="status", type="boolean"),
 *         @OA\Property(property="title", type="string")
 *     }
 * )
 */
class OnboardingGroup extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'lang',
        'title',
        'status'
    ];


    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'lang' => $this->lang,
            'title' => $this->title,
            'status' => $this->status,
            'onboarding' => $this->onboarding()->orderBy('order', 'asc')->get(),
        ];
    }

    public function onboarding()
    {
        return $this->hasMany('App\Models\Central\Onboarding');
    }
}
