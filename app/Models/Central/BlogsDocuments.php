<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class BlogsDocuments extends Model
{
    use SoftDeletes;


    protected $fillable = [
        'folder_id', 'name', 'path',
        'comment', 'size',
        'upload_status', 'download_link'
    ];
    
    /**
     * Get the Invoice record associated with the document.
     */
    public function blog()
    {
        return $this->belongsTo('App\Models\Blog');
    }

    public function getDownloadUrl($expiration = 3600)
    {
        return Storage::temporaryUrl(
            "$this->path/$this->name",
            now()->addSeconds(intval($expiration))
        );
    }
}

