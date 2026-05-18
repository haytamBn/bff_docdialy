<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Class MedicalDocumentCategory
 * @package App
 * @OA\Schema(
 *     schema="MedicalDocumentCategoryRequest",
 *     type="object",
 *     title="MedicalDocumentCategory Request",
 *     required={"name_fr", "name_en", "name_ar"},
 *     properties={
 *         @OA\Property(property="name_en", type="string"),
 *         @OA\Property(property="name_fr", type="string"),
 *         @OA\Property(property="name_ar", type="string"),
 *         @OA\Property(property="path", type="text"),
 *         @OA\Property(property="file_name", type="string"),
 *         @OA\Property(property="is_active", type="boolean"),
 *         @OA\Property(property="description", type="text"),
 *     }
 * )
 */
class MedicalDocumentCategory extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = ['key', 'name_en', 'name_fr', 'name_ar', 'path', 'file_name', 'is_active', 'description'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function mobileToArray($lang = 'fr', $with_documents_size = false): array
    {
        $fieldName = "name_" . $lang;
        $name = isset($this->$fieldName) ? $this->$fieldName : $this->name_fr;

        $data = [
            'id' => $this->id,
            'name' => $name,
            'file_name' => $this->file_name,
            'download_url' => $this->getDownloadUrl(3600),
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];

        if ($with_documents_size) {
            $data['documents_count'] = $this->documents_count ?? 0;
            $data['documents_size_sum'] = $this->centralPatientDocuments ? $this->centralPatientDocuments->sum('size') : 0;
            $data['unviewed_shared_documents_count'] = $this->unviewed_shared_documents_count ?? 0;
        }
        return $data;

    }

    public function getDownloadUrl($expiration = 3600): ?string
    {
        return $this->path ? Storage::temporaryUrl(
            (string) $this->path,
            now()->addSeconds((int) $expiration)
        ) : null;
    }

    /**
     * Transform the model into an array.
     */
    public function toArray(): array
    {
        $defaultArray = parent::toArray();
        $customArray = [
            'path' => $this->getDownloadUrl(3600),
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];

        return array_merge($defaultArray, $customArray);
    }

    /**
     * Get the profile record associated with the document.
     */
    public function centralPatientDocuments(): HasMany
    {
        return $this->hasMany(CentralPatientDocument::class);
    }

}
