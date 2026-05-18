<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ConsultationDocument extends Model
{
    protected $fillable = [
        'folder_id', 'name', 'path',
        'comment', 'size',
        'upload_status', 'download_link','consultation_id'
    ];
    
    /**
     * Get the consultation record associated with the document.
     */
    public function consultation()
    {
        return $this->belongsTo('App\Consultation');
    }

    public function getDownloadUrl($expiration)
    {
        return Storage::temporaryUrl(
            "$this->path/$this->name",
            now()->addSeconds(intval($expiration))
        );
    }
}
