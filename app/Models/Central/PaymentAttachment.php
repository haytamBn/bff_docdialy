<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentAttachment extends Model
{
    protected $connection;

    protected $casts = [
        'id' => 'string',
    ];

    protected $fillable = [
        'payment_id',
        'uploaded_by',
        'file_name',
        'file_path',
        'file_type',
        'mime_type',
        'file_size',
        'public_url',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($attachment) {
            $attachment->id = (string) Str::uuid();
        });
    }

    public function getIncrementing()
    {
        return false;
    }

    public function getKeyType()
    {
        return 'string';
    }

    public function payment()
    {
        return $this->belongsTo('App\Models\Central\Payment');
    }

    public function uploadedBy()
    {
        return $this->belongsTo('App\Models\Central\User', 'uploaded_by');
    }

    public function getDownloadUrl($expiration = 3600)
    {
        return Storage::temporaryUrl(
            "$this->file_path/$this->file_name",
            now()->addSeconds(intval($expiration))
        );
    }
}
