<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Faq
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="FaqRequest",
 *     type="object",
 *     title="Faq Request",
 *     properties={
 *         @OA\Property(property="lang", type="string"),
 *         @OA\Property(property="type", type="string", enum={"captin","erp","website", "app"}),
 *         @OA\Property(property="faq_categorie_id", type="integer"),
 *         @OA\Property(property="isActive", type="boolean")
 *     }
 * )
 */
class Faq extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'faq_categorie_id',
        'lang',
        'type',
        'isActive'
    ];

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'lang' => $this->lang ?? null,
            'type' => $this->type ?? null,
            'faq_categorie_id' => $this->faqCategorie ?? null,
            'isActive' => $this->isActive ?? false,
            'faq' => $this->faqsQuestionsResponses()->orderBy('order', 'asc')->get() ?? null,
        ];
    }

    public function faqsQuestionsResponses()
    {
        return $this->hasMany('App\Models\Central\FaqQuestionResponse');
    }

    public function faqCategorie()
    {
        return $this->belongsTo('App\Models\Central\FaqCategorie');
    }
}
