<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class SupportResponse
 * @package App
 * @OA\Schema(
 *     schema="SupportResponseRequest",
 *     type="object",
 *     title="SupportResponse Request",
 *     required={
 *         "support_request_id", "user_id",
 *     },
 *     properties={
 *         @OA\Property(property="support_request_id", type="integer"),
 *         @OA\Property(property="user_id", type="integer"),
 *         @OA\Property(property="response", type="string"),
 *     }
 * )
 */
class SupportResponse extends Model
{
    protected $connection;
    protected $fillable = [
        'support_request_id',
        'user_id',
        'response',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * Transform the model into an array.
     */
    public function backofficeToArray(): array
    {
        return [
            'id' => $this->id,
            'support_request' => $this->supportRequest ?? [],
            'user' => $this->user ?? null,
            'response' => $this->response ?? null,
            'created_at' => (new \DateTime($this->created_at))->getTimestamp(),
            //'created_at' => $this->created_at ? $this->created_at->format("Y-m-d\TH:i:s.u\Z") : null,
            'updated_at' => (new \DateTime($this->updated_at))->getTimestamp(),
            //'updated_at' => $this->updated_at ? $this->updated_at->format("Y-m-d\TH:i:s.u\Z") : null,
        ];
    }

    /**
     * Transform the model into an array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'support_request_id' => $this->support_request_id ?? null,
            'user_first_name' => optional($this->user)->first_name ?? null,
            'user_last_name' => optional($this->user)->last_name ?? null,
            'response' => $this->response ?? null,
            'created_at' => (new \DateTime($this->created_at))->getTimestamp(),
            //'created_at' => $this->created_at ? $this->created_at->format("Y-m-d\TH:i:s.u\Z") : null,
            'updated_at' => (new \DateTime($this->updated_at))->getTimestamp(),
            //'updated_at' => $this->updated_at ? $this->updated_at->format("Y-m-d\TH:i:s.u\Z") : null,
        ];
    }

    public function supportRequest()
    {
        return $this->belongsTo(SupportRequest::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
