<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Blog
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="BlogRequest",
 *     type="object",
 *     title="Blog Request",
 *     properties={
 *         @OA\Property(property="title", type="string"),
 *         @OA\Property(property="content", type="string")
 *     }
 * )
 */
class Blog extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'lang',
        'title',
        'content',
        'content_mobile',
        'share_at',
        'active',
        'slug'
    ];
    protected $casts = [
        'active' => 'boolean',
    ];

    public function toArray(): array
    {
        $document = $this->documents()->first();
        return [
            'id' => $this->id,
            'lang' => $this->lang ?? null,
            'title' => $this->title ?? null,
            'content' => $this->content ?? null,
            'content_mobile' => $this->content_mobile ?? null,
            'share_at' => $this->share_at ?? null,
            'active' => $this->active ?? null,
            'slug' => $this->slug,
            'activity' => $this->activity->count(),
            'file' => $document ? $document->getDownloadUrl() : null
        ];
    }

    /**
     * Get the documents records associated with the consultation.
     */
    public function documents()
    {
        return $this->hasMany('App\Models\Central\BlogsDocuments');
    }

    /**
     * Get the documblog activityents records.
     */
    public function activity()
    {
        return $this->hasMany('App\Models\Central\BlogActivity');
    }

    public function mobileToArray(): array
    {
        $document = $this->documents()->first();
        return [
            'id' => $this->id,
            'title' => $this->title ?? null,
            'content' => $this->content ?? null,
            'content_mobile' => $this->content_mobile ?? null,
            'share_at' => $this->share_at ?? null,
            'slug' => $this->slug,
            'activities_count' => $this->activity->count(),
            'file' => $document ? $document->getDownloadUrl() : null
        ];
    }
}
