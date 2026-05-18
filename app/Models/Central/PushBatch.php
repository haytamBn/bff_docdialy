<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Class PushBatch
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="PushBatchRequest",
 *     type="object",
 *     title="PushBatch Request",
 *     properties={
 *         @OA\Property(property="user_id", type="integer"),
 *         @OA\Property(property="gender", type="string", enum={"all","male","female"}),
 *         @OA\Property(property="title_fr", type="string"),
 *         @OA\Property(property="title_en", type="string"),
 *         @OA\Property(property="title_ar", type="string"),
 *         @OA\Property(property="title_dr", type="string"),
 *         @OA\Property(property="content_fr", type="text"),
 *         @OA\Property(property="content_en", type="text"),
 *         @OA\Property(property="content_ar", type="text"),
 *         @OA\Property(property="content_dr", type="text"),
 *         @OA\Property(property="language_strategy", type="string", enum={"user_preference","force_single"}),
 *         @OA\Property(property="forced_language", type="string", enum={"fr","en","ar","dr"}),
 *         @OA\Property(property="status", type="string", enum={"pending","in_progress","completed","failed"}),
 *         @OA\Property(property="sent_at", type="integer"),
 *         @OA\Property(property="scheduled_at", type="integer"),
 *         @OA\Property(property="error_count", type="integer"),
 *     }
 * )
 */
class PushBatch extends Model
{
    use SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'user_id',
        'gender',
        'title_fr',
        'title_en',
        'title_ar',
        'title_dr',
        'content_fr',
        'content_en',
        'content_ar',
        'content_dr',
        'language_strategy',
        'forced_language',
        'status',
        'sent_at',
        'scheduled_at',
        'error_count',
        'central_patient_ids'
    ];
    protected $casts = [
        'central_patient_ids' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($push_batch) {
            if (empty($push_batch->id)) {
                $push_batch->id = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toArray(): array
    {
        $array = parent::toArray();
        unset($array['user_id'], $array['central_patient_ids'], $array['error_count']);

        $array['title'] = $this->title_fr
            ?? $this->title_en
            ?? $this->title_ar
            ?? $this->title_dr
            ?? null;

        $array['content'] = $this->content_fr
            ?? $this->content_en
            ?? $this->content_ar
            ?? $this->content_dr
            ?? null;

        $array['user'] = $this->user ?? null;

        $array['created_at'] = optional($this->created_at)->getTimestamp();
        $array['updated_at'] = optional($this->updated_at)->getTimestamp();

        return $array;
    }

}
