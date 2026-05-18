<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralSharedDocuments;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\PatientDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class SharedDocumentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/shared-documents",
     *   summary="list shared documents for connected doctor",
     *   tags={"SHARED_DOCUMENT"},
     *   @OA\Parameter(
     *           name="keyword",
     *           in="query",
     *           required=false,
     *           description="search by name"
     *       ),
     *   @OA\Parameter(
     *           name="is_temp",
     *           in="query",
     *           required=false,
     *           description="search by is_temp"
     *       ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $connected_user_id = auth('api')->id();

        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $shared_documents = CentralSharedDocuments::query()
            ->whereHas('centralPatientDocument')
            ->selectRaw('batch_uuid, COUNT(*) as documents_count, MAX(' . $order_by . ') as latest')
            ->where('shared_with', 'doctor')
            ->where('central_doctor_tenant_id', $connected_user_id);

        if ($request->filled('keyword')) {
            $shared_documents = $shared_documents->whereHas('centralPatient', function ($query) use ($request) {
                $query->where(DB::raw("CONCAT(first_name, ' ', last_name)"),
                    'ILIKE',
                    "%" . $request->keyword . "%");
            });
        }

        if ($request->filled('is_temp')) {
            $shared_documents = $shared_documents->where('is_temp', $request->is_temp);
        }

        if ($request->filled('batch_uuid')) {
            $shared_documents = $shared_documents->where('batch_uuid', $request->batch_uuid);
        }

        $shared_documents = $shared_documents->groupBy('batch_uuid')
            ->orderBy('latest', $order)
            ->paginate($offset, ['*'], 'page', $page);

        $batch_uuids = $shared_documents->pluck('batch_uuid')->toArray();

        $documents = CentralSharedDocuments::query()
            ->with(['centralPatient', 'centralPatientDocument.medicalDocumentCategory'])
            ->whereIn('batch_uuid', $batch_uuids)
            ->orderBy($order_by, $order)
            ->get()
            ->groupBy('batch_uuid');

        foreach ($shared_documents as $key => $batch) {
            $batch_uuid = $batch->batch_uuid;
            $documents_for_batch = $documents->get($batch_uuid, collect());

            $first_document = $documents_for_batch->first();

            $patient_id = $first_document->tenant_patient_id ?? null;
            $patient_first_name = optional($first_document->centralPatient)->first_name ?? null;
            $patient_last_name = optional($first_document->centralPatient)->last_name ?? null;
            $gender = optional($first_document->centralPatient)->gender ?? 'male';
            $shared_at = optional($first_document)->shared_at ?? null;
            $is_temp = optional($first_document)->is_temp ?? false;
            $medical_document_category = optional(optional(optional($first_document)->centralPatientDocument)->medicalDocumentCategory)->name_fr ?? null;

            $shared_documents[$key] = array_merge($batch->toArray(), [
                'patient_id' => $patient_id,
                'patient_first_name' => $patient_first_name,
                'patient_last_name' => $patient_last_name,
                'gender' => $gender,
                'shared_at' => $shared_at,
                'is_temp' => $is_temp,
                'medical_document_category' => $medical_document_category,
                'documents' => $documents_for_batch->map(function ($doc) {
                    return [
                        'id' => $doc->id,
                        'document_path' => $doc->document_path,
                        'document_name' => $doc->document_name,
                        'download_url' => $doc->getDownloadUrl(3600),
                    ];
                })->values(),
                'documents_count' => $documents_for_batch->count(),
            ]);
        }

        $data = array_merge($shared_documents->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/shared-documents/{batch_uuid}",
     *   summary="store shared documents to their specific user",
     *   tags={"SHARED_DOCUMENT"},
     *   @OA\Parameter(
     *          name="batch_id",
     *          in="path",
     *          required=true,
     *          description="batch_uuid id"
     *    ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function store($batch_uuid): \Symfony\Component\HttpFoundation\Response
    {
        $tenant = tenant();
        $documents_id = CentralSharedDocuments::where('batch_uuid', $batch_uuid)
            ->pluck('tenant_document_id')
            ->toArray();

        $documents = PatientDocument::withTrashed()
            ->whereIn('id', $documents_id)
            ->get();

        if ($documents->every->trashed()) {
            $documents->each->restore();

            return ResponseBuilder::asSuccess(200)
                ->withMessage('documents_successfully_uploaded')
                ->build();
        }

        if ($documents->every->is_temp === false) {
            return ResponseBuilder::asSuccess(200)
                ->withMessage('documents_successfully_uploaded')
                ->build();
        }

        $size = $documents->sum(function ($doc) {
            return $doc->is_temp ? ($doc->size ?? 0) : 0;
        });

        $checked = check_size($size);
        if ($checked['can_uploaded'] === false) {
            return ResponseBuilder::asSuccess(413)
                ->withMessage('size_limit_reached')
                ->build();
        }

        $packID = $checked['packID'];
        $offerID = $checked['offerID'];

        if ($offerID !== 0) {
            Subscription::where('id', $offerID)->increment('storage_size', $size);
        } elseif ($packID !== 0) {
            SubscriptionPack::where('id', $packID)->increment('pack_limit', $size);
        }

        foreach ($documents as $document) {
            if ($document->trashed()) {
                $document->restore();
            }

            if ($document->is_temp == true) {
                $source_path = $document->path;
                $new_path = "$tenant->id/patients/$document->patient_id/" . now()->timestamp;

                if (Storage::disk('scaleway')->exists($source_path . '/' . $document->name)) {
                    Storage::disk('scaleway')->copy($source_path . '/' . $document->name,
                        $new_path . '/' . $document->name);
                }
                $document->path = $new_path;
            }

            $document->is_temp = false;
            $document->save();
        }

        return ResponseBuilder::asSuccess(200)
            ->withMessage('documents_successfully_uploaded')
            ->build();
    }


}
