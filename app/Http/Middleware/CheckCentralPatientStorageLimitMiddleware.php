<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CheckCentralPatientStorageLimitMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $central_patient = Auth::guard()->user();
        if (!$central_patient) {
            return ResponseBuilder::asError(401)->withMessage('user_not_found')->build();
        }

        $default_limit = config('packs.default_patient_storage.limit', 0.09765625);
        $pack_limit = $default_limit;
        $consumption = $central_patient->storage_limit;

        $central_pack_usages = $central_patient->packUsages()
            ->with(['centralPatientPack.packObject'])
            ->where('is_active', true)
            ->get();

        foreach ($central_pack_usages as $usage) {
            $pack = $usage->centralPatientPack;
            if ($pack && $pack->packObject && $pack->packObject->object === 'STORAGE') {
                $consumption += $usage->pack_limit;
                $pack_limit += $pack->pack_limit;
            }
        }

        if ($pack_limit >= isa_convert_bytes_to_specified_v2($consumption, 'G', 10)) {
            return $next($request);
        }

        Log::channel('storage')->debug('Checking storage usage for central patient.', [
            'central_patient_id' => $central_patient->id ?? null,
            'consumption' => isa_convert_bytes_to_specified_v2($consumption, 'G', 10),
            'limit' => $pack_limit,
            'endpoint' => $request->path(),
            'timestamp' => now()->toDateTimeString(),
        ]);
        return ResponseBuilder::asError(403)->withMessage('exceeding_insertions_limit_authorized_storage')->build();
    }
}
