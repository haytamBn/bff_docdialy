<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SupportRequestDocument extends Model
{
    protected $connection;
    protected $fillable = [
        'folder_id', 'name', 'path',
        'comment', 'size', 'hash',
        'public_url', 'download_link', 'support_request_id',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * Get the Invoice record associated with the document.
     */
    public function supportRequest()
    {
        return $this->belongsTo(SupportRequest::class);
    }

    /**
     * Transform the resource into an array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'comment' => $this->comment,
            'size' => $this->size,
            'support_request_id' => $this->support_request_id,
            'download_link' => $this->getDownloadUrl() ?? null,
        ];
    }

    public function getDownloadUrl($expiration = 3600)
    {
        return Storage::temporaryUrl(
            "$this->path/$this->name",
            now()->addSeconds((int)$expiration)
        );
    }
}
