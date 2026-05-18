<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProfileDocument extends Model
{
    protected $fillable = [
        'folder_id', 'name', 'path',
        'comment', 'size', 'public_url',
        'type', 'upload_status', 'download_link'
    ];

    /**
     * Get the profile record associated with the document.
     */
    public function profile()
    {
        return $this->belongsTo('App\Profile');
    }

    public function getDownloadUrl($expiration)
    {
        return Storage::temporaryUrl(
            "$this->path/$this->name",
            now()->addSeconds(intval($expiration))
        );
    }
}
