<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class OnboardingDocuments extends Model
{
    use SoftDeletes;


    protected $fillable = [
        'folder_id', 'name', 'path',
        'comment', 'size',
        'upload_status', 'download_link'
    ];
    
    /**
     * Get the onboarding svg
     */
    public function onboarding()
    {
        return $this->belongsTo('App\Models\Onboarding');
    }

    public function getDownloadUrl($expiration = 3600)
    {
        return Storage::temporaryUrl(
            "$this->path/$this->name",
            now()->addSeconds(intval($expiration))
        );
    }
}

