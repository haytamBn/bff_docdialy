<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    protected $connection;
    protected $table = 'feedbacks';
    protected $fillable = ['id', 'central_patient_id', 'feedback_type_id', 'desc'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }
    public function feedbackType()
    {
        return $this->belongsTo(FeedbackType::class);
    }

    public function centralPatient()
    {
        return $this->belongsTo(CentralPatient::class);
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */

    public function toArray(): array
    {
        return [
            'id' => $this->id ?? null,
            'central_patient' => $this->centralPatient ? $this->centralPatient->toArray() : null,
            'feedback_type' => $this->feedbackType ? $this->feedbackType->toArray() : null,
            'comment' => $this->comment ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
        ];
    }
}
