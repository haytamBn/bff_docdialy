<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

/**
 * Class Announcement
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="AnnouncementRequest",
 *     type="object",
 *     title="Announcement Request",
 *     description="Multilingual announcement model",
 *     required={"banner_path_fr", "start_date", "expiry_date", "is_enabled"},
 *     @OA\Property(property="title_fr", type="string", example="Annonce en français"),
 *     @OA\Property(property="title_en", type="string", example="Announcement in English"),
 *     @OA\Property(property="title_ar", type="string", example="إعلان بالعربية"),
 *     @OA\Property(property="title_dr", type="string", example="اعلان به دری"),
 *     @OA\Property(property="body_fr", type="string", example="Contenu en français"),
 *     @OA\Property(property="body_en", type="string", example="English content"),
 *     @OA\Property(property="body_ar", type="string", example="محتوى الإعلان"),
 *     @OA\Property(property="body_dr", type="string", example="محتوای اعلان"),
 *     @OA\Property(property="banner_path_fr", type="string", example="banners/banner_path_fr.png"),
 *     @OA\Property(property="banner_path_en", type="string", example="banners/banner_path_en.png"),
 *     @OA\Property(property="banner_path_ar", type="string", example="banners/banner_path_ar.png"),
 *     @OA\Property(property="banner_path_dr", type="string", example="banners/banner_path_dr.png"),
 *     @OA\Property(property="start_date", type="string", format="date-time", example="2025-05-12T08:00:00Z"),
 *     @OA\Property(property="expiry_date", type="string", format="date-time", example="2025-06-12T08:00:00Z"),
 *     @OA\Property(property="is_enabled", type="boolean", example=true),
 *     @OA\Property(property="created_by", type="integer", example=456)
 * )
 */
class Announcement extends Model
{
    protected $fillable = [
        'title_fr',
        'title_en',
        'title_ar',
        'title_dr',
        'body_fr',
        'body_en',
        'body_ar',
        'body_dr',
        'banner_path_fr',
        'banner_path_en',
        'banner_path_ar',
        'banner_path_dr',
        'start_date',
        'expiry_date',
        'is_enabled',
        'created_by'
    ];

    public function creator()
    {
        return $this->belongsTo(CentralPatient::class, 'created_by');
    }

    public function views()
    {
        return $this->hasMany(AnnouncementView::class);
    }

    public function scopeActive($query)
    {
        $now = Carbon::now()->timestamp;
        return $query->where('is_enabled', true)
            ->where('start_date', '<=', $now)
            ->where('expiry_date', '>=', $now);
    }

    public function getTemporaryAssetUrl(?string $path): ?string
    {
        return !empty($path) ? Storage::temporaryUrl($path, now()->addHour()) : null;
    }

    public function mobileToArray(string $locale = 'fr'): array
    {
        $bannerPath = $this->{"banner_path_$locale"} ?? $this->banner_path_fr;
        return [
            'id' => $this->id,
            'title' => $this->{"title_$locale"} ?? $this->title_fr,
            'body' => $this->{"body_$locale"} ?? $this->body_fr,
            'banner_path' => $bannerPath,
            'banner_url' => $this->getTemporaryAssetUrl($bannerPath),
            'start_date' => $this->start_date,
            'expiry_date' => $this->expiry_date
        ];
    }

    public function toArray()
    {
        $array = parent::toArray();

        foreach (['fr', 'en', 'ar', 'dr'] as $lang) {
            $path = $this->{"banner_path_$lang"} ?? null;
            $array["banner_{$lang}_url"] = $path ? $this->getTemporaryAssetUrl($path) : null;
        }

        return $array;
    }
}
