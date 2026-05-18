<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class StorageService
{
    public function checkSize($size, $central_patient): bool
    {
        $default_limit = config('packs.default_patient_storage.limit', 0.09765625);
        $pack_limit = $default_limit;
        $consumption = $central_patient->storage_size + $size;

        if (isa_convert_bytes_to_specified_v2($consumption, 'G', 10) <= $pack_limit) {
            return true;
        }

        $central_pack_usages = $central_patient->packUsages()
            ->with(['centralPatientPack.packObject'])
            ->where('is_active', true)
            ->get();

        foreach ($central_pack_usages as $usage) {
            $pack = $usage->centralPatientPack;
            if ($pack && $pack->packObject && $pack->packObject->object === 'STORAGE') {
                $consumption += $usage->pack_limit;
                $pack_limit += $pack->pack_limit;

                if ($pack_limit >= isa_convert_bytes_to_specified_v2($consumption, 'G', 10)) {
                    return true;
                }
            }
        }
        Log::channel('storage')->debug('Checking storage usage for central patient.', [
            'central_patient_id' => $central_patient->id ?? null,
            'consumption' => isa_convert_bytes_to_specified_v2($consumption, 'G', 10),
            'limit' => $pack_limit,
            'timestamp' => now()->toDateTimeString(),
        ]);
        return false;
    }
}