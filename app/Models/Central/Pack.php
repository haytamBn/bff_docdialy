<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Pack
 * @package App
 * @OA\Schema(
 *     schema="PackRequest",
 *     type="object",
 *     title="Pack Request",
 *     required={"name","unit","pack_limit","price","pack_object_id"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="unit", type="string"),
 *         @OA\Property(property="price", type="float"),
 *         @OA\Property(property="pack_object_id", type="integer"),
 *         @OA\Property(property="pack_limit", type="integer"),
 *         @OA\Property(property="duration", type="integer"),
 *         @OA\Property(property="customized", type="boolean"),
 *         @OA\Property(property="active", type="boolean")
 *     }
 * )
 */
class Pack extends Model
{
    use SoftDeletes;

    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }


    protected $fillable=[
        'name' ,'unit' ,'price' ,'pack_object_id' ,'pack_limit' ,'duration' ,'customized','active'
    ];

    public function packObject() {
        if($this->pack_object_id) return $this->belongsTo('App\Models\Central\PackObject');
        return null;
    }

    /**
     * Set active state for the pack record.
     */
    public function toggleActivate(Bool $value): void
    {
        $this->active = $value;
        $this->save();
    }
}
