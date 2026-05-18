<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ConfigTemplate extends Model
{
    protected $table = 'config_templates';

    protected $fillable = [
        'doctor_id',
        'is_visible',
        'header_content',
        'footer_content',
    ];

    public function media()
    {
        return $this->hasMany(ConfigTemplateMedia::class, 'config_template_id');
    }

    public function doctor()
    {
        return $this->belongsTo('App\User','doctor_id');

    }
}
