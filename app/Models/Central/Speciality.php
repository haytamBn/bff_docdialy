<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;


/**
 * Class Speciality
 * @package App
 * @OA\Schema(
 *     schema="SpecialityRequest",
 *     type="object",
 *     title="Speciality Request",
 *     required={"name", "language", "code", "currency"},
 *     properties={
 *         @OA\Property(property="name_en", type="string"),
 *         @OA\Property(property="name_fr", type="string"),
 *     }
 * )
 */
class Speciality extends Model
{
    protected $connection;
    protected $fillable = ['name_en', 'name_fr', 'name_ar', 'path', 'file_name'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * Transform the model into an array.
     */
    public function toArray(): array
    {
        $defaultArray = parent::toArray();
        $customArray = [
            'path' => $this->getDownloadUrl(3600) ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];

        return array_merge($defaultArray, $customArray);
    }

    public function getDownloadUrl($expiration = 3600): ?string
    {
        if (empty($this->path)) {
            return null;
        }
        try {
            return Storage::temporaryUrl(
                (string)$this->path,
                now()->addSeconds((int)$expiration)
            );
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la génération de l\'URL temporaire : ' . $e->getMessage());
            return null;
        }
    }

    public function doctors()
    {
        return $this->belongsToMany(CentralDoctor::class, 'central_doctor_specialities');
    }

    public function mobileToArray($lang = 'fr'): array
    {
        $fieldName = "name_" . $lang;
        $name = isset($this->$fieldName) ? $this->$fieldName : $this->name_fr;

        return [
            'id' => $this->id,
            'name' => $name,
            'file_name' => $this->file_name,
            'path' => $this->getDownloadUrl(3600),
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
