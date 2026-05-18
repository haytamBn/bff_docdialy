<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ConfigTemplateMedia extends Model
{
    protected $table = 'config_template_media';

    protected $fillable = [
        'config_template_id',
        'path',
        'public_url',
        'source',
        'token',
        'width',
        'height',
        'style',
    ];

    public function template()
    {
        return $this->belongsTo(ConfigTemplate::class, 'config_template_id');
    }

    public function getTemporaryUrl($expiration = 3600)
    {
        return Storage::temporaryUrl(
            $this->path,                        
            now()->addSeconds($expiration)      
        );
    }
}
