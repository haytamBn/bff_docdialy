<?php

namespace App\Models\Central;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Log;

/**
 * Class UsefulResource
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="UsefulResourceRequest",
 *     type="object",
 *     title="Useful Resource Request",
 *     description="Schema representing a useful resource such as a helpful link, emergency contact number, email address, or other information.",
 *     required={"label_fr", "label_en", "label_ar", "type"},
 *     properties={
 *         @OA\Property(
 *             property="id",
 *             type="integer",
 *             example=1,
 *             description="Unique identifier of the resource."
 *         ),
 *         @OA\Property(
 *             property="label_fr",
 *             type="string",
 *             example="Numéro d'urgence de la police",
 *             description="Resource label in French."
 *         ),
 *         @OA\Property(
 *             property="label_en",
 *             type="string",
 *             example="Police emergency number",
 *             description="Resource label in English."
 *         ),
 *         @OA\Property(
 *             property="label_ar",
 *             type="string",
 *             example="رقم الطوارئ للشرطة",
 *             description="Resource label in Arabic."
 *         ),
 *         @OA\Property(
 *             property="file_name",
 *             type="string",
 *             example="police_guide.pdf",
 *             nullable=true,
 *             description="Optional file name attached to the resource."
 *         ),
 *         @OA\Property(
 *             property="path",
 *             type="string",
 *             example="/uploads/resources/police_guide.pdf",
 *             nullable=true,
 *             description="File storage path or URL for the attached file."
 *         ),
 *         @OA\Property(
 *             property="type",
 *             type="string",
 *             enum={"link", "emergency", "mail", "other"},
 *             example="emergency",
 *             description="Type of resource (link, emergency number, mail, or other)."
 *         ),
 *         @OA\Property(
 *             property="value",
 *             type="string",
 *             example="+212 19",
 *             nullable=true,
 *             description="The resource value, such as a URL, phone number, or email address."
 *         ),
 *         @OA\Property(
 *             property="order",
 *             type="integer",
 *             example=1,
 *             description="Display order for sorting resources."
 *         ),
 *         @OA\Property(
 *             property="is_active",
 *             type="boolean",
 *             example=true,
 *             description="Indicates whether the resource is active or not."
 *         )
 *     }
 * )
 */
class UsefulResource extends Model
{
    protected $connection;
    protected $fillable = [
        'label_fr',
        'label_en',
        'label_ar',
        'type',
        'value',
        'order',
        'is_active',
        'file_name',
        'path'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected function getTranslatedLabel(string $lang): string
    {
        switch ($lang) {
            case 'en':
                return $this->label_en;
            case 'ar':
            case 'dr':
                return $this->label_ar;
            default:
                return $this->label_fr;
        }
    }

    public function toArray($lang = 'fr'): array
    {
        $defaultArray = parent::toArray();
        $customArray = [
            'label' => $this->getTranslatedLabel($lang),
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
        } catch (Exception $e) {
            Log::error('Error while generating the temporary URL: ' . $e->getMessage());
            return null;
        }
    }
}
