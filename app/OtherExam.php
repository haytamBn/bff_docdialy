<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class OtherExam
 * @package App
 * @OA\Schema(
 *     schema="OtherExamRequest",
 *     type="object",
 *     title="Other Exam Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class OtherExam extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name','code'
    ];
}
