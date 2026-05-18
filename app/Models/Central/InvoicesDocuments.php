<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class InvoicesDocuments extends Model
{
    use SoftDeletes;


    protected $fillable = [
        'folder_id', 'name', 'path',
        'comment', 'size',
        'upload_status', 'download_link','consultation_id'
    ];
    
    /**
     * Get the Invoice record associated with the document.
     */
    public function invoice()
    {
        return $this->belongsTo('App\Models\Invoice');
    }

    public function getDownloadUrl($expiration)
    {
        return Storage::temporaryUrl(
            "$this->path/$this->name",
            now()->addSeconds(intval($expiration))
        );
    }
}

