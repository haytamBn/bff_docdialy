<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class SupportRequest
 * @package App
 * @OA\Schema(
 *     schema="SupportRequestRequest",
 *     type="object",
 *     title="SupportRequest Request",
 *     required={
 *         "status", "category",
 *     },
 *     properties={
 *         @OA\Property(property="status", type="string", enum={"open","in_progress","closed"}),
 *         @OA\Property(property="priority", type="string", enum={"high","low","medium"}),
 *         @OA\Property(property="category", type="string", enum={"technical_issues","usage_questions","account_issues", "feedback_and_improvements", "billing_and_subscription", "general_support"}),
 *         @OA\Property(property="tenant_id", type="string"),
 *         @OA\Property(property="tenant_doctor_id", type="uuid"),
 *         @OA\Property(property="object", type="string"),
 *         @OA\Property(property="doctor_first_name", type="string"),
 *         @OA\Property(property="doctor_last_name", type="string"),
 *         @OA\Property(property="description", type="text"),
 *         @OA\Property(property="assigned_to", type="integer"),
 *         @OA\Property(property="created_by_id", type="integer"),
 *     }
 * )
 */
class SupportRequest extends Model
{
    protected $connection;
    protected $fillable = [
        'object',
        'priority',
        'description',
        'category',
        'tenant_id',
        'tenant_doctor_id',
        'assigned_to',
        'status',
        'doctor_first_name',
        'doctor_last_name',
        'created_by_id',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function responses()
    {
        return $this->hasMany(SupportResponse::class);
    }

    public function cabinet()
    {
        return $this->belongsTo(Cabinet::class, 'tenant_id', 'tenant_id');
    }

    public function central_doctor()
    {
        return $this->belongsTo(CentralDoctor::class, 'tenant_doctor_id', 'tenant_doctor_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * Transform the model into an array.
     */
    public function toArray(): array
    {
        if ($this->documents) {
            foreach ($this->documents as $document) {
                $documents[] = [
                    'id' => $document->id,
                    'name' => $document->name,
                    'path' => $document->getDownloadUrl(),
                ];
            }
        }

        return [
            'id' => $this->id,
            'object' => $this->object ?? null,
            'description' => $this->description ?? null,
            'category' => $this->category ?? null,
            'tenant_id' => $this->tenant_id ?? null,
            'tenant_doctor_id' => $this->tenant_doctor_id ?? null,
            'doctor_first_name' => $this->doctor_first_name ?? null,
            'doctor_last_name' => $this->doctor_last_name ?? null,
            'cabinet_name' => optional($this->cabinet)->name ?? null,
            'assigned_to' => $this->assigned_to ?? null,
            'created_by' => $this->created_by ?? null,
            'status' => $this->status ?? null,
            'priority' => $this->priority ?? null,
            'responses' => $this->responses ?? [],
            'documents' => $documents ?? [],
            'documents_count' => $this->documents()->count() ?? 0,
            'created_at' => (new \DateTime($this->created_at))->getTimestamp(),
            //'created_at' => $this->created_at ? $this->created_at->format("Y-m-d\TH:i:s.u\Z") : null,
            'updated_at' => (new \DateTime($this->updated_at))->getTimestamp(),
            //'updated_at' => $this->updated_at ? $this->updated_at->format("Y-m-d\TH:i:s.u\Z") : null,
        ];
    }

    /**
     * Get the documents records associated with the support request.
     */
    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SupportRequestDocument::class, 'support_request_id');
    }
}
