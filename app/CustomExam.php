<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Custom Exam
 * @package App
 * @OA\Schema(
 *     schema="CustomExamRequest",
 *     type="object",
 *     title="Costum Exam Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class CustomExam extends Model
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
