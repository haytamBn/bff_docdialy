<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class FeedbackType extends Model
{
    protected $connection;
    protected $table = 'feedback_types';
    protected $fillable = ['id', 'name_fr', 'name_en', 'name_ar'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */

    public function toArray(): array
    {
        return [
            'id' => $this->id ?? null,
            'name_fr' => $this->name_fr ?? null,
            'name_en' => $this->name_en ?? null,
            'name_ar' => $this->name_ar ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @param FeedbackType $type
     * @param string $lang
     * @return array
     */
    public function typeToArray($lang = 'fr'): array
    {
        $name = 'name_' . $lang;
        return [
            'id' => $this->id,
            'name' => $this->$name ?? $this->name_fr,
        ];
    }

}
