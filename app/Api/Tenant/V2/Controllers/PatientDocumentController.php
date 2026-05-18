<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\CreateNotificationJob;
use App\Jobs\ShareDocumentWithPatientJob;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralPatient;
use App\Models\Central\CentralSharedDocuments;
use App\Notification;
use App\Patient;
use App\PatientDocument;
use App\Services\CentralPatientMedicalDocument\Create;
use App\Services\PatientDocument\Create as CreateDocument;
use App\Services\PatientDocument\Destroy as DestroyDocument;
use App\Services\StorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PatientDocumentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @param $patient_id
     * @param  Request  $request
     * @return Response
     */
    public function index($patient_id, Request $request): Response
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $patient = Patient::find($patient_id);
        if ($patient) {
            $documents = PatientDocument::where('patient_id', $patient_id)
                ->where('is_temp', false)
                ->orderBy($order_by, $order)->paginate($offset);
            $data = array_merge($documents->toArray(), ['order_by' => $order_by, 'order' => $order]);

            return ResponseBuilder::asSuccess(200)->withData($data)->build();
        }
        return ResponseBuilder::asError(400)->withMessage($patient->errors());

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param $patient_id
     * @param  Request  $request
     * @return Response
     */
    public function store($patient_id, Request $request): Response
    {
        if ($request->documents > 0) {
            for ($x = 0; $x < $request->documents; $x++) {
                $rulesDocument = [
                    'documents_file_' . $x => 'mimes:pdf,doc,docx,xls,xlsx,xlt,png,jpeg,jpg,dcm,DCM',
                    'documents_file_name_' . $x => 'string',
                    'documents_size_' . $x => 'numeric|max:10485760',
                ];
                $v = Validator::make($request->all(), $rulesDocument);
                if ($v->fails()) {
                    return ResponseBuilder::error(422, [], $v->errors()->messages());
                }
            }
            for ($x = 0; $x < $request->documents; $x++) {
                $document_creator = new CreateDocument($patient_id, $request, $x);
                $result = $document_creator->execute();
            }

            if ($result['success']) {
                return ResponseBuilder::asSuccess(200)->withData($result['data']['document']->toArray())->build();
            }
        }
        return ResponseBuilder::asError(500)->withMessage($result['errors'])->build();

    }

    /**
     * Get a temporal download url of the specified document.
     *
     * @param $patient_id
     * @param  $id
     * @param  Request  $request
     * @return Response
     */
    public function downloadUrl($patient_id, $id, Request $request): Response
    {
        $patient = Patient::find($patient_id);
        if ($patient) {
            $document = $patient->documents()->find($id);
            if ($document) {
                $download_url = $document->getDownloadUrl(
                    $request->get('expiration', 3600)
                );

                return ResponseBuilder::asSuccess(200)->withData([
                    'id' => $id,
                    'download_url' => $download_url,
                ])->build();
            }
            return ResponseBuilder::asError(404)->withMessage(
                "Document with id $id, does not exist."
            );
        }
        return ResponseBuilder::asError(404)->withMessage(
            "Patient with id $patient_id, does not exist."
        );
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  $patient_id
     * @param  $id
     * @return Response
     */
    public function update($patient_id, $id, Request $request): Response
    {
        $patient = Patient::find($patient_id);
        if ($patient) {
            $document = $patient->documents()->find($id);
            if ($document) {
                // $document_updater = new UpdateDocument($document, $request);
                // $result = $document_updater->execute();
                //
                // return ResponseBuilder::asSuccess(200)->withData(
                // $result['data']['document']->toArray()
                // )->build();
                $document->comment = $request->get('comment', $document->comment);
                $document->save();

                return ResponseBuilder::asSuccess(200)->withData(
                    $document->toArray()
                )->build();
            }
            return ResponseBuilder::asError(404)->withMessage(
                "Document with id $id, does not exist."
            );
        }
        return ResponseBuilder::asError(404)->withMessage(
            "Patient with id $patient_id, does not exist."
        );
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param $patient_id
     * @param  $id
     * @param  Request  $request
     * @return Response
     */
    public function destroy($patient_id, $id, Request $request): Response
    {
        $patient = Patient::find($patient_id);
        if (!$patient) {
            return ResponseBuilder::asError(404)
                ->withMessage("patient_with_id_{$patient_id}_does_not_exist");
        }

        $document = $patient->documents()->find($id);
        if (!$document) {
            return ResponseBuilder::asError(404)
                ->withMessage("document_with_id_{$id}_does_not_exist");
        }

        $central_shared_document = CentralSharedDocuments::query()
            ->where('tenant_document_id', $document->id)
            ->where('tenant_patient_id', $patient->id)
            ->where('tenant_id', tenant('id'))
            ->where('is_temp', false)
            ->first();
        if ($central_shared_document) {
            $tenant_notification = Notification::query()
                ->where('central_shared_document_id', $central_shared_document->id)->first();
            if ($tenant_notification) {
                $tenant_notification->delete();
            }
            $central_shared_document->delete();
        }

        (new DestroyDocument($document, $request))->execute();

        return ResponseBuilder::asSuccess(204)->build();
    }

    /**
     * @OA\Post (
     *   path="/api/tenant/patients/{patient_id}/share-documents",
     *   summary="share a documents",
     *   tags={"PatientDocument"},
     *    @OA\Parameter(
     *          name="patient_id",
     *          in="path",
     *          required=true,
     *          description="patient id"
     *    ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function shareDocuments(
        $patient_id,
        Request $request,
        StorageService $storageService
    ): Response {
        $rules = [
            'documents' => 'required|array',
            'documents.*.id' => 'required|exists:patient_documents,id',
            'documents.*.medical_document_category_key' => 'required|in:parapharmacy_medicines,biologies,exams,endoscopies,explorations,anapaths,other',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $patient = Patient::find($patient_id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        $central_patient_id = $patient->resolveCentralPatientId(true);
        $central_patient = CentralPatient::find($central_patient_id);

        if ($central_patient) {
            $user = auth()->user();
            $uploaded_documents = [];
            $batch_uuid = Str::uuid();

            $tenant_id = tenant('id');
            $central_doctor = CentralDoctor::where([
                ['tenant_doctor_id', $user->id], ['tenant_id', $tenant_id]
            ])->first();
            if ($central_doctor) {
                $request_documents = $request->input('documents', []);
                foreach ($request_documents as $index => $request_document) {
                    $document = PatientDocument::find($request_document['id']);
                    if (!$document) {
                        return ResponseBuilder::asError(404)->withMessage('document_not_found')->build();
                    }
                    $medical_document_category_key = $request_document['medical_document_category_key'] ?? null;
                    if (!$storageService->checkSize($document->size, $central_patient)) {
                        $title = __('documents.documents_shared_title', [], $central_patient->device_language ?? "fr");
                        $body = __(
                            'documents.cannot_share_due_to_storage',
                            ['doctor' => optional($central_doctor)->name],
                            $central_patient->device_language ?? "fr"
                        );
                        $notification_data = [
                            [
                                'type' => 'increase_storage',
                                'central_appointment_id' => null,
                                'central_patient_id' => $central_patient->id,
                                'tenant_id' => null,
                                'title' => 'shared_document',
                                'content' => $body,
                                'push_notifiable_id' => now(),
                                'push_notifiable_type' => 'App\Models\Central\CentralSharedDocuments',
                                'fcm_token' => $central_patient->fcm_token ?? null,
                                'push_notification_title' => $title,
                            ]
                        ];
                        CreateNotificationJob::dispatch($notification_data);

                        return ResponseBuilder::asError(404)->withMessage('patient_storage_is_not_sufficient')->build();
                    }
                    try {
                        $document_creator = new Create($central_patient->id,
                            $document->toArray(), $document->name, $request,
                            $medical_document_category_key, true);
                        $result = $document_creator->execute();

                        if ($result['success']) {
                            $uploaded_doc = $result['data']['document'];
                            $uploaded_documents[] = $result['data']['document']->toArray();
                            ShareDocumentWithPatientJob::dispatch(
                                $uploaded_doc,
                                $tenant_id,
                                $patient->id,
                                $batch_uuid,
                                $central_doctor->id,
                                $central_doctor->tenant_doctor_id ?? null,
                                $medical_document_category_key ?? 'other',
                                $document
                            );
                        }
                    } catch (Throwable $e) {
                        Log::channel('storage')->error("Document upload failed for index $index: " . $e->getMessage());
                    }
                }
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('central_patient_not_found')->build();
        }
        return ResponseBuilder::asSuccess(200)->withData(['documents' => $uploaded_documents])->build();
    }


    /**
     *
     * @OA\Put(
     *   path="patients/{patient_id}/documents/{id}",
     *   summary="update medical-documents",
     *   tags={"PatientDocument"},
     *
     *    @OA\Parameter(
     *         name="patient_id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="documents id"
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
    public function updateNameOfDocument($patient_id, $id, Request $request): Response
    {
        $document = PatientDocument::find($id);
        if (!$document) {
            return ResponseBuilder::asError(404)->withMessage('document_not_found')->build();
        }

        $rules = [
            'name' => 'required|string',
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
                $document->name = $new_name;
                $document->save();
            }
        }
        return ResponseBuilder::asSuccess(201)->withData($document->toArray())->build();
    }

}
