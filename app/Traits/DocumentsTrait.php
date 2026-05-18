<?php

namespace App\Traits;

use App\Models\Central\CentralDoctor;
use App\Profile;
use Tenancy;


trait DocumentsTrait
{
    /**
     * Get url document 
     *
     * @param  CentralDoctor $docdialy_doctor
     * @param  Profile $docdialy_doctor
     * @param  string $id
     * @param int expiration $name
     *
     * @return array
     */
    public function downloadUrl(CentralDoctor $docdialy_doctor, Profile $profile, $id, $expiration = 3600)
    {
        $tenant = Tenancy::find($docdialy_doctor->tenant_id);
        $object = $tenant->run(function ($tenant) use ($docdialy_doctor, $profile, $id, $expiration) {
            $document = $profile->documents()->find($id);
            if ($document) {
                $download_url = $document->getDownloadUrl($expiration);
                return ['status' => true, 'url' => $download_url];
            }
            return ['status' => false, 'message' => "Document with id $id, does not exist."];
        });

        return $object;
    }
}
