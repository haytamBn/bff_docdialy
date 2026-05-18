<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class FaqQuestionResponse
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="FaqQuestionResponseRequest",
 *     type="object",
 *     title="Faq Question and Response Request",
 *     properties={
 *         @OA\Property(property="faq_id", type="integer"),
 *         @OA\Property(property="question", type="string"),
 *         @OA\Property(property="response", type="string"),
 *         @OA\Property(property="order", type="integer")
 *     }
 * )
 */
class FaqQuestionResponse extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'faq_id',
        'question',
        'response',
        'order'
    ];


    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question ?? null,
            'response' => $this->response ?? null,
            'order' => $this->order,
        ];
    }
}
