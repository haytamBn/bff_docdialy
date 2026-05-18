<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Citation
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="CitationRequest",
 *     type="object",
 *     title="Citation Request",
 *     required={"content", "author"},
 *     properties={
 *         @OA\Property(property="content", type="string"),
 *         @OA\Property(property="author", type="string"),
 *         @OA\Property(property="active", type="boolean")
 *     }
 * )
 */
class Citation extends Model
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
        'content', 'author', 'active'
    ];

    /**
     * Transform the resource into an array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'content' => $this->content ?? null,
            'author' => $this->author ?? null,
            'active' => $this->active ?? false
        ];
    }
}
