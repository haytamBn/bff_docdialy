<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\ExternalDoctorSharingEmailJob;
use App\Jobs\PatientSharedDocumentJob;
use App\Jobs\ShareDocumentWithDoctorJob;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralPatientDocument;
use App\Models\Central\CentralSharedDocuments;
use App\Models\Central\ExternalDoctorSharingToken;
use App\Models\Central\MedicalDocumentCategory;
use App\Patient;
use App\Services\CentralPatientMedicalDocument\Create as CreateDocument;
use App\Services\CentralPatientMedicalDocument\Destroy as DestroyDocument;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Tenancy;
use Throwable;

class CentralPatientDocumentController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard');
    }

    /**
     * @OA\Get (
     *   path="/api/mobile/medical-document-categories",
     *   summary="get medical-document-categories",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return Response
     */
    public function getMedicalDocumentCategories(Request $request): Response
    {
        $order = $request->query('order', 'asc');
        $lang = $request->header('lang', "fr");

        $medical_document_categories = MedicalDocumentCategory::query()
            ->orderBy('id', $order)
            ->get();

        $list_medical_document_categories = $medical_document_categories->map(function ($medical_document_category) use
        (
            $lang
        ) {
            return $medical_document_category->mobileToArray($lang);
        });
        return response()->json($list_medical_document_categories);
    }

    /**
     * @OA\Get (
     *   path="/api/mobile/medical-document-categories/{id}/documents",
     *   summary="get medical-documents by categories",
     *   tags={"MOBILE"},
     *     @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          description="medical documents categories id"
     *      ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function index(Request $request, $id): Response
    {
        $offset = $request->query('offset', 5);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $medical_document_category = MedicalDocumentCategory::find($id);
        if (!$medical_document_category) {
            return ResponseBuilder::asError(404)->withMessage('medical_document_category_not_found')->build();
        }

        $user_id = auth('mobile-api')->id();

        $medical_documents = CentralPatientDocument::query()
            ->where('medical_document_category_id', $medical_document_category->id)
            ->with(['medicalDocumentCategory', 'centralSharedDocuments.centralDoctor'])
            ->where('central_patient_id', $user_id)
            ->where('type', 'medical_document')
            ->orderBy($order_by, $order);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $keyword = "%" . $request->keyword . "%";
            $medical_documents = $medical_documents->where(function ($query) use ($keyword) {
                $query->where(DB::raw("CONCAT(name, ' ', comment)"), 'ILIKE',
                    $keyword)->orWhereHas('centralSharedDocuments', function ($subQuery) use ($keyword) {
                    $subQuery->where('shared_with', 'patient')
                        ->whereHas('centralDoctor', function ($doctorQuery) use ($keyword) {
                            $doctorQuery->where('name', 'ILIKE', $keyword);
                        });
                });
            });
        }

        $list_medical_documents = $medical_documents->paginate($offset, ['*'], 'page', $page);
        foreach ($list_medical_documents as $key => $medical_document) {
            $list_medical_documents[$key] = $medical_document->mobileToArray($lang);
        }
        return response()->json($list_medical_documents);
    }

    /**
     * @OA\Get (
     *   path="/api/mobile/medical-document-categories/list",
     *   summary="get medical-documents by categories",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getDocumentsByCategories(Request $request): JsonResponse
    {
        $offset = $request->query('offset', 5);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'updated_at');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $user_id = auth('mobile-api')->id();

        $medical_document_categories = MedicalDocumentCategory::query()
            ->with([
                'centralPatientDocuments' => function ($query) use ($user_id) {
                    $query->where('central_patient_id', $user_id)
                        ->where('type', 'medical_document');
                }
            ])
            ->withCount([
                'centralPatientDocuments as documents_count' => function ($query) use ($user_id) {
                    $query->where('central_patient_id', $user_id)
                        ->where('type', 'medical_document');
                },
                'centralPatientDocuments as unviewed_shared_documents_count' => function ($query) use ($user_id) {
                    $query->where('central_patient_id', $user_id)
                        ->where('type', 'medical_document')
                        ->whereHas('centralSharedDocuments', function ($subQuery) {
                            $subQuery->where('shared_with', 'patient');
                        })
                        ->where('is_viewed', false);
                }
            ])
            ->whereHas('centralPatientDocuments', function ($query) use ($user_id) {
                $query->where('central_patient_id', $user_id)
                    ->where('type', 'medical_document');
            })
            ->orderBy($order_by, $order);


        $list_medical_document_categories = $medical_document_categories->paginate($offset, ['*'], 'page', $page);
        foreach ($list_medical_document_categories as $key => $medical_document_category) {
            $list_medical_document_categories[$key] = $medical_document_category->mobileToArray($lang, true);
        }
        return response()->json($list_medical_document_categories);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/medical-documents/{id}",
     *   summary="get medical-documents",
     *   tags={"MOBILE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="medical-documents id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function show($id, Request $request): Response
    {
        $central_patient = auth('mobile-api')->user();

        $document = $central_patient->documents()
            ->with(['centralSharedDocuments.centralDoctor', 'medicalDocumentCategory'])
            ->find($id);
        if (!$document) {
            return ResponseBuilder::asError(404)->withMessage("document_not_found")->build();
        }

        if (!$document->is_viewed) {
            $document->update([
                'is_viewed' => true,
                'viewed_at' => now(),
            ]);
        }

        return ResponseBuilder::asSuccess()->withData($document->mobileToArray('fr', true))->build();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/mobile/medical-documents/{id}",
     *   summary="update medical-documents",
     *   tags={"MOBILE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="medical-documents id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function update($id, Request $request): Response
    {
        $central_patient = auth('mobile-api')->user();

        $document = $central_patient->documents()->find($id);
        if (!$document || $document->type !== 'medical_document') {
            return ResponseBuilder::asError(404)->withMessage('document_not_found')->build();
        }

        $rules = [
            'name' => 'nullable|string',
            'comment' => 'nullable|string',
            'medical_document_category_id' => 'nullable|integer|exists:medical_document_categories,id',
            'mime_type' => 'nullable|string',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        if ($request->filled('name')) {
            $original_extension = pathinfo($document->name, PATHINFO_EXTENSION);
            $base_name = $request->name;

            $new_name = $base_name . '.' . $original_extension;

            if ($new_name !== $document->name) {
                Storage::copy("$document->path/$document->name", "$document->path/$new_name");
                Storage::disk('scaleway')->delete("$document->path/$document->name");

                $request->merge(['name' => $new_name]);

                CentralSharedDocuments::where('central_patient_document_id', $document->id)
                    ->where('is_temp', true)
                    ->update(['document_name' => $new_name]);
            }
        }
        $document->update($request->only(['name', 'comment', 'medical_document_category_id', 'mime_type']));

        return ResponseBuilder::asSuccess(201)->withData($document->mobileToArray())->build();
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/medical-documents",
     *   summary="store a medical documents",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function store(Request $request): Response
    {
        $central_patient = auth('mobile-api')->user();

        $rules = [
            'name' => 'nullable|string',
            'comment' => 'nullable|string',
            'medical_document_category_id' => 'required|integer|exists:medical_document_categories,id',
            'documents' => 'required|array',
            'documents.*.file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,xlt,png,jpeg,jpg,dcm,DCM',
            'documents.*.name' => 'required|string',
            'documents.*.size' => 'required|numeric',
            'documents.*.mime_type' => 'required|string',
            'is_extern' => 'nullable|boolean',
            'central_doctor_id' => 'required_if:is_extern,false|string|exists:central_doctors,id',
            'is_temp' => 'required_with:central_doctor_id|boolean',
            'extern_doctor_first_name' => 'required_if:is_extern,true|string',
            'extern_doctor_last_name' => 'required_if:is_extern,true|string',
            'extern_doctor_email' => 'required_if:is_extern,true|string|email',
            'extern_doctor_speciality_id' => 'required_if:is_extern,true|integer|exists:specialities,id',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        if (filter_var($request->is_extern, FILTER_VALIDATE_BOOLEAN)) {
            $name_override = $request->input('name');
            $uploaded_document_ids = [];

            foreach ($request->documents as $index => $document) {
                $final_name = $name_override
                    ? $name_override . '_' . ($index + 1)
                    : $document['name'];

                try {
                    $document_creator = new CreateDocument(
                        $central_patient->id,
                        $document,
                        $final_name . '.' . $document['file']->getClientOriginalExtension(),
                        $request
                    );
                    $result = $document_creator->execute();

                    if ($result['success']) {
                        $uploaded_doc = $result['data']['document'];
                        $uploaded_document_ids[] = $uploaded_doc->id;
                    }
                } catch (Throwable $e) {
                    Log::channel('storage')->error("Document upload failed for index $index: " . $e->getMessage());
                }
            }

            $request->merge(['document_ids' => $uploaded_document_ids]);
            return $this->shareWithExternalDoctor(
                $central_patient,
                $uploaded_document_ids,
                $request->extern_doctor_email,
                $request->extern_doctor_first_name,
                $request->extern_doctor_last_name,
                $request->extern_doctor_speciality_id
            );
        }

        $uploaded_documents = [];
        $name_override = $request->input('name');
        $batch_uuid = Str::uuid();

        $tenant = null;
        $patient = null;

        if ($request->filled('central_doctor_id')) {
            $central_doctor = CentralDoctor::find($request->central_doctor_id);

            try {
                $tenant = Tenancy::find($central_doctor->tenant_id);
            } catch (Exception $e) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $patient = $tenant->run(function () use ($central_patient) {
                return Patient::query()
                    ->where('central_patient_id', $central_patient->id)
                    ->orWhere(function ($query) use ($central_patient) {
                        $query->where('email', $central_patient->email)
                            ->where('mobile', $central_patient->mobile);
                    })
                    ->first();
            });

            if (!$patient) {
                return ResponseBuilder::asError(404)->withMessage('patient_not_found_in_cabinet')->build();
            }
        }

        $flag = false;
        foreach ($request->documents as $index => $document) {
            $final_name = $name_override
                ? $name_override . '_' . ($index + 1)
                : $document['name'];

            try {
                $document_creator = new CreateDocument($central_patient->id, $document,
                    $final_name . '.' . $document['file']->getClientOriginalExtension(), $request);
                $result = $document_creator->execute();

                if ($result['success']) {
                    $uploaded_doc = $result['data']['document'];
                    $uploaded_documents[] = $result['data']['document']->toArray();

                    if ($tenant && $patient) {
                        ShareDocumentWithDoctorJob::dispatch(
                            $uploaded_doc,
                            $tenant->id,
                            $patient->id,
                            $request->is_temp,
                            $batch_uuid,
                            $request->central_doctor_id,
                            $central_doctor->tenant_doctor_id ?? null
                        );
                        $flag = true;
                    }
                }
            } catch (Throwable $e) {
                Log::channel('storage')->error("Document upload failed for index $index: " . $e->getMessage());
            }
        }

        if ($flag) {
            $details = [
                'to' => $central_doctor->email ?? null,
                'doctor_name' => $central_doctor->name ?? null,
                'patient_last_name' => $central_patient->last_name ?? null,
                'patient_first_name' => $central_patient->first_name ?? null,
            ];
            PatientSharedDocumentJob::dispatch($details);
        }

        return ResponseBuilder::asSuccess(200)->withData(['documents' => $uploaded_documents])->build();
    }

    private function shareWithExternalDoctor(
        $central_patient,
        array $document_ids,
        string $extern_doctor_email,
        string $extern_doctor_first_name,
        string $extern_doctor_last_name,
        int $extern_doctor_speciality_id
    ): Response {
        $batch_uuid = Str::uuid();
        $token = Str::uuid();
        $expires_at = now()->addHours(48);

        $sharing_token = ExternalDoctorSharingToken::create([
            'token' => $token,
            'batch_uuid' => $batch_uuid,
            'email' => $extern_doctor_email,
            'first_name' => $extern_doctor_first_name,
            'last_name' => $extern_doctor_last_name,
            'speciality_id' => $extern_doctor_speciality_id,
            'central_patient_id' => $central_patient->id,
            'expires_at' => $expires_at,
        ]);

        $documents = $central_patient->documents()->whereIn('id', $document_ids)->get();

        foreach ($documents as $document) {
            CentralSharedDocuments::create([
                'batch_uuid' => $batch_uuid,
                'central_patient_id' => $central_patient->id,
                'central_patient_document_id' => $document->id,
                'shared_with' => 'external_doctor',
                'document_path' => $document->path,
                'document_name' => $document->name,
                'shared_at' => now()->timestamp,
                'is_temp' => true,
            ]);
        }

        $doctor_name = $extern_doctor_first_name . ' ' . $extern_doctor_last_name;
        $patient_name = $central_patient->first_name . ' ' . $central_patient->last_name;
        $documents_count = $documents->count();

        $query = http_build_query([
            'doctor' => $doctor_name,
            'patient' => $patient_name,
            'documents' => $documents_count,
        ]);
        $sharing_url = env('BASE_URL') . "/shared-documents/{$token}?" . $query;

        $email_details = [
            'to' => $extern_doctor_email,
            'doctor_name' => $doctor_name,
            'patient_name' => $patient_name,
            'sharing_url' => $sharing_url,
            'expires_at' => $expires_at,
            'documents_count' => $documents_count,
        ];

        ExternalDoctorSharingEmailJob::dispatch($email_details);

        return ResponseBuilder::asSuccess(200)
            ->withMessage('documents_shared_successfully')
            ->withData(['sharing_url' => $sharing_url, 'expires_at' => $expires_at, 'data' => $sharing_token])
            ->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/mobile/medical-documents/{id}",
     *   summary="Delete medical-documents",
     *   tags={"MOBILE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="medical-documents id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function destroy($id, Request $request): Response
    {
        $central_patient = auth('mobile-api')->user();

        $document = $central_patient->documents()->find($id);
        if (!$document || $document->type !== 'medical_document') {
            return ResponseBuilder::asError(404)->withMessage('document_not_found')->build();
        }
        $document_destroyer = new DestroyDocument($document, $request);
        $result = $document_destroyer->execute();

        return ResponseBuilder::asSuccess(201)->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/mobile/medical-document-categories/{id}/documents",
     *   summary="Delete medical-documents by cateories",
     *   tags={"MOBILE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="medical-document-categories id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function documentsDeleteByCategories($id, Request $request): Response
    {
        $central_patient = auth('mobile-api')->user();

        $medical_document_category = MedicalDocumentCategory::find($id);
        if (!$medical_document_category) {
            return ResponseBuilder::asError(404)->withMessage('medical_document_category_not_found')->build();
        }

        $documents = $central_patient->documents()
            ->where('medical_document_category_id', $medical_document_category->id)
            ->where('type', 'medical_document')
            ->get();

        if ($documents->isEmpty()) {
            return ResponseBuilder::asError(404)->withMessage('documents_not_found')->build();
        }

        $documents->each(function ($document) use ($request) {
            (new DestroyDocument($document, $request))->execute();
        });

        return ResponseBuilder::asSuccess(201)->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/mobile/medical-documents",
     *   summary="Delete medical-documents",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function bulkDestroy(Request $request): Response
    {
        $central_patient = auth('mobile-api')->user();

        $rules = [
            'ids' => 'required|array',
            'ids.*' => 'integer|distinct|exists:central_patient_documents,id'
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $documents = $central_patient->documents()
            ->whereIn('id', $request->ids)
            ->where('type', 'medical_document')
            ->get();

        if ($documents->isEmpty()) {
            return ResponseBuilder::asError(404)->withMessage('documents_not_found')->build();
        }

        $documents->each(function ($document) use ($request) {
            (new DestroyDocument($document, $request))->execute();
        });

        return ResponseBuilder::asSuccess(201)->build();
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/share/medical-documents",
     *   summary="share a medical documents",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function shareMedicalDocuments(Request $request): Response
    {
        $central_patient = auth('mobile-api')->user();

        $rules = [
            'document_ids' => 'required|array',
            'document_ids.*' => 'integer|exists:central_patient_documents,id',
            'is_extern' => 'required|boolean',
            'central_doctor_id' => 'required_if:is_extern,false|string|exists:central_doctors,id',
            'is_temp' => 'required_with:central_doctor_id|boolean',
            'extern_doctor_first_name' => 'required_if:is_extern,true|string',
            'extern_doctor_last_name' => 'required_if:is_extern,true|string',
            'extern_doctor_email' => 'required_if:is_extern,true|string|email',
            'extern_doctor_speciality_id' => 'required_if:is_extern,true|integer|exists:specialities,id',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        if (filter_var($request->is_extern, FILTER_VALIDATE_BOOLEAN)) {
            return $this->shareWithExternalDoctor(
                $central_patient,
                $request->document_ids,
                $request->extern_doctor_email,
                $request->extern_doctor_first_name,
                $request->extern_doctor_last_name,
                $request->extern_doctor_speciality_id
            );
        }

        $batch_uuid = Str::uuid();

        $tenant = null;
        $patient = null;

        if ($request->filled('central_doctor_id')) {
            $central_doctor = CentralDoctor::find($request->central_doctor_id);

            try {
                $tenant = Tenancy::find($central_doctor->tenant_id);
            } catch (Exception $e) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $patient = $tenant->run(function () use ($central_patient) {
                return Patient::query()
                    ->where('central_patient_id', $central_patient->id)
                    ->orWhere(function ($query) use ($central_patient) {
                        $query->where('email', $central_patient->email)
                            ->where('mobile', $central_patient->mobile);
                    })
                    ->first();
            });

            if (!$patient) {
                return ResponseBuilder::asError(404)->withMessage('patient_not_found_in_cabinet')->build();
            }
        }

        $documents = $central_patient->documents()->whereIn('id', $request->document_ids)->get();

        $flag = false;
        foreach ($documents as $index => $document) {

            try {
                if ($tenant && $patient) {
                    ShareDocumentWithDoctorJob::dispatch(
                        $document,
                        $tenant->id,
                        $patient->id,
                        $request->is_temp,
                        $batch_uuid,
                        $request->central_doctor_id,
                        $central_doctor->tenant_doctor_id ?? null
                    );
                    $flag = true;
                }
            } catch (Throwable $e) {
                Log::channel('storage')->error("Document share failed for index $index: " . $e->getMessage());
            }
        }

        if ($flag) {
            $details = [
                'to' => $central_doctor->email ?? null,
                'doctor_name' => $central_doctor->name ?? null,
                'patient_last_name' => $central_patient->last_name ?? null,
                'patient_first_name' => $central_patient->first_name ?? null,
            ];
            PatientSharedDocumentJob::dispatch($details);
        }

        return ResponseBuilder::asSuccess(200)->withMessage('documents_shared_successfully')->build();
    }
}
