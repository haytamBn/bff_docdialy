<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Class FaqCategorie
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="FaqCategorieRequest",
 *     type="object",
 *     title="Faq Categorie Request",
 *     properties={
 *         @OA\Property(property="title", type="string"),
 *         @OA\Property(property="title_en", type="string"),
 *         @OA\Property(property="title_ar", type="string"),
 *         @OA\Property(property="title_dr", type="string"),
 *         @OA\Property(property="svg_name", type="string"),
 *     }
 * )
 */

class FaqCategorie extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'title_en',
        'title_ar',
        'title_dr',
        'svg_name'
    ];


    public function toArray(): array
    {
        $title = $this->title;
        switch(app('request')->header("lang", 'fr')) {
            case 'en':
                $title = $this->title_en;
                break;
            case 'ar':
                $title = $this->title_ar;
                break;
            case 'dr':
                $title = $this->title_dr;
                break;
        }
        return [
            'id' => $this->id,
            'title' => $title,
            'slug' => Str::slug($title, '-'),
            'svg_name' => $this->svg_name,
        ];
    }
}
