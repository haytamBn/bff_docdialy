<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Onboarding
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="OnboardingRequest",
 *     type="object",
 *     title="Onboarding Request",
 *     properties={
 *         @OA\Property(property="title", type="string"),
 *         @OA\Property(property="description", type="string"),
 *         @OA\Property(property="onboarding_group_id", type="integer"),
 *         @OA\Property(property="order", type="integer")
 *     }
 * )
 */
class Onboarding extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'onboarding_group_id',
        'title',
        'description',
        'order'
    ];

    public function toArray(): array
    {
        $document = $this->documents()->first();
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'order' => $this->order,
            'document' => $document ? $document->getDownloadUrl() : null
        ];
    }

    /**
     * Get the svg onboarding
     */
    public function documents()
    {
        return $this->hasMany('App\Models\Central\OnboardingDocuments');
    }
}
