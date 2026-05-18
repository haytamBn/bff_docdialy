<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Class DashboardImage
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="DashboardImageRequest",
 *     type="object",
 *     title="DashboardImage Request",
 *     required={"name", "path"},
 *     properties={
 *         @OA\Property(property="content", type="string"),
 *         @OA\Property(property="author", type="string"),
 *         @OA\Property(property="active", type="boolean"),
 *         @OA\Property(property="size", type="integer")
 *     }
 * )
 */
class DashboardImage extends Model
{
    protected $connection;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'path', 'active', 'size'
    ];

    public function getDownloadUrl($expiration = 3600): string
    {
        return Storage::disk('scaleway')->temporaryUrl(
            (string)$this->path,
            now()->addSeconds((int)$expiration)
        );
    }

    /**
     * Transform the resource into an array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name ?? null,
            'path' => $this->getDownloadUrl(3600) ?? null,
            'active' => $this->active
        ];
    }
}
