<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Consultation;
use App\Http\Controllers\Controller;
use App\Jobs\CreateNotificationJob;
use App\Jobs\ShareDocumentWithPatientJob;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralPatient;
use App\Patient;
use App\PrescriptionDocument;
use App\Services\CentralPatientMedicalDocument\Create as CreateDocument;
use App\Services\StorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Throwable;

class PrescriptionDocumentController extends Controller
{

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:consultation-list|consultation-create|consultation-edit|consultation-delete',
            ['only' => ['index', 'store']]);
        $this->middleware('permission:consultation-create', ['only' => ['store']]);
        $this->middleware('permission:consultation-edit', ['only' => ['update']]);
        $this->middleware('permission:consultation-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/consultations/{id}/prescription_documents",
     *   summary="list all prescription documents of a consultation",
     *   tags={"Consultations"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     */
    public function getAllByConsultationId($id)
    {
        $consultation = Consultation::find($id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found')->build();
        }

        $prescriptionDocuments = PrescriptionDocument::where([
            ['consultation_id', $consultation->id],
        ])->get();

        $data = [];
        foreach ($prescriptionDocuments as $prescriptionDocument) {
            $data[] = $this->toArray($prescriptionDocument);
        }
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     * PrescriptionDocument toArray.
     */
    public function toArray($prescriptionDocument)
    {
        $result = [
            'id' => $prescriptionDocument->id,
            'consultation_id' => $prescriptionDocument->consultation_id,
            'name' => $prescriptionDocument->name,
            'content' => $prescriptionDocument->content,
        ];

        return $result;
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/consultations/{consultation_id}/prescription_documents",
     *   summary="Add prescription document",
     *   tags={"PrescriptionDocument"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="prescription document object",
     *         @OA\JsonContent(ref="#/components/schemas/PrescriptionDocumentRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $consultation_id
     * @param  Request  $request
     */
    public function store($consultation_id, Request $request)
    {
        $rules = [
            'name' => 'string',
            'content' => 'string',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $consultation = Consultation::find($consultation_id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found')->build();
        }

        $prescriptionDocument = $consultation->prescriptionDocuments()->create($request->all());

        if ($prescriptionDocument->save()) {
            return ResponseBuilder::asSuccess(200)->withData($this->toArray($prescriptionDocument))->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('an Error happened while saving the prescriptionDocument.')->build();
        }
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/consultations/{consultation_id}/prescription_documents/batch",
     *   summary="Add prescription documents as batch",
     *   tags={"PrescriptionDocument"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="array of prescription document objects",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="prescriptionDocuments",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/PrescriptionDocumentRequest")
     *             )
     *         )
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $consultation_id
     * @param  Request  $request
     */
    public function batchStore($consultation_id, Request $request)
    {
        $rules = [
            'prescriptionDocuments' => 'required|array',
            'prescriptionDocuments.*.name' => 'string',
            'prescriptionDocuments.*.content' => 'string',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $consultation = Consultation::find($consultation_id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found')->build();
        }

        $data = [];
        foreach ($request->get('prescriptionDocuments') as $prescriptionDocument) {
            $record = $consultation->prescriptionDocuments()->create($prescriptionDocument);

            if (!$record->save()) {
                $data['errors'][] = 'an Error happened while saving the prescriptionDocument ' . $prescriptionDocument->name . '" .';
            }

            $data['data'][] = $this->toArray($record);
        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/consultations/{consultation_id}/prescription_documents/{id}",
     *   summary="show prescription document",
     *   tags={"PrescriptionDocument"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="prescription document id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $consultation_id
     * @param  int  $id
     * @param  Request  $request
     */
    public function show($consultation_id, $id)
    {
        $consultation = Consultation::find($consultation_id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found')->build();
        }

        $prescriptionDocument = PrescriptionDocument::find($id);
        if (!$prescriptionDocument) {
            return ResponseBuilder::asError(404)->withMessage('prescription not found')->build();
        }

        return ResponseBuilder::success($this->toArray($prescriptionDocument));
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/consultations/{consultation_id}/prescription_documents/batch",
     *   summary="update prescription document as batch",
     *   tags={"PrescriptionDocument"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="array of prescription document objects",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="prescriptionDocuments",
     *                 type="array",
     *                 @OA\Items(
     *                     required={"id"},
     *                     allOf={
     *                         @OA\Schema(ref="#/components/schemas/PrescriptionDocumentRequest"),
     *                         @OA\Schema(
     *                             @OA\Property(
     *                                 property="id",
     *                                 type="integer"
     *                             )
     *                         )
     *                     }
     *                 )
     *             )
     *         )
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $consultation_id
     * @param  Request  $request
     */
    public function batchUpdate($consultation_id, Request $request)
    {
        $rules = [
            'prescriptionDocuments' => 'required|array',
            'prescriptionDocuments.*.name' => 'string',
            'prescriptionDocuments.*.content' => 'string',
            'prescriptionDocuments.*.id' => 'integer',
            'prescriptionDocuments.*.consultation_id' => 'integer',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $consultation = Consultation::find($consultation_id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found')->build();
        }

        $data = [];
        foreach ($request->get('prescriptionDocuments') as $prescriptionDocument) {
            if (!array_key_exists('id', $prescriptionDocument)) {
                $record = $consultation->prescriptionDocuments()->create($prescriptionDocument);
            } else {
                $record = PrescriptionDocument::find($prescriptionDocument['id']);
                $record->update($prescriptionDocument);
            }

            if (!$record->save()) {
                $data['errors'][] = 'an Error happened while saving the prescriptionDocument ' . $prescriptionDocument->name . '" .';
            }

            $data['data'][] = $this->toArray($record);
        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Patch( path="/api/tenant/consultations/{consultation_id}/prescription_documents/{id}",
     *   summary="update prescription document",
     *   tags={"PrescriptionDocument"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Prescription Document object",
     *         @OA\JsonContent(ref="#/components/schemas/PrescriptionDocumentRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $consultation_id
     * @param  int  $id
     * @param  Request  $request
     */
    public function update($consultation_id, $id, Request $request)
    {
        $rules = [
            'name' => 'string',
            'content' => 'string',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $consultation = Consultation::find($consultation_id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found')->build();
        }

        $prescriptionDocument = PrescriptionDocument::firstWhere('id', $id);
        if (!$prescriptionDocument) {
            return ResponseBuilder::asError(404)->withMessage('prescriptionDocument not found')->build();
        }

        $prescriptionDocument->update($request->all());

        if ($prescriptionDocument->save()) {
            return ResponseBuilder::asSuccess(200)->withData($this->toArray($prescriptionDocument))->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('an Error happened while saving the prescriptionDocument.')->build();
        }
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/consultations/{consultation_id}/prescription_documents/{id}",
     *   summary="delete prescription document",
     *   tags={"PrescriptionDocument"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="prescription document id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $consultation_id
     * @param  int  $id
     * @return Response
     */
    public function destroy($consultation_id, $id)
    {
        $consultation = Consultation::find($consultation_id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found')->build();
        }

        $prescriptionDocument = PrescriptionDocument::find($id);
        if (!$prescriptionDocument) {
            return ResponseBuilder::asError(404)->withMessage('prescriptionDocument not found')->build();
        }

        if ($prescriptionDocument->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('prescriptionDocument deleted successfully')->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('an Error happened while deleting the prescriptionDocument.')->build();
        }
    }

    /**
     * @OA\Post (
     *   path="/api/tenant/consultations/{consultation_id}/share-documents",
     *   summary="share a medical documents",
     *   tags={"PrescriptionDocument"},
     *    @OA\Parameter(
     *          name="consultation_id",
     *          in="path",
     *          required=true,
     *          description="consultation id"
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
        $consultation_id,
        Request $request,
        StorageService $storageService
    ): \Symfony\Component\HttpFoundation\Response {


        $rules = [
            'documents' => 'required|array',
            'documents.*.file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,xlt,png,jpeg,jpg,dcm,DCM',
            'documents.*.name' => 'required|string',
            'documents.*.size' => 'required|numeric',
            'documents.*.mime_type' => 'required|string',
            'documents.*.medical_document_category_key' => 'required|in:parapharmacy_medicines,biologies,exams,endoscopies,explorations,anapaths,other',

        ];


        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $consultation = Consultation::find($consultation_id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found')->build();
        }

        $central_patient_id = $consultation->patient->resolveCentralPatientId(true);
        $central_patient = CentralPatient::find($central_patient_id);
        $flag = false;
        if ($central_patient) {

            $user = Auth::user();
            $uploaded_documents = [];
            $batch_uuid = Str::uuid();

            $tenant_id = tenant('id');
            $central_doctor = CentralDoctor::where([
                ['tenant_doctor_id', $user->id], ['tenant_id', $tenant_id]
            ])->first();
            if ($central_doctor) {
                $request_documents = $request->input('documents', []);
                foreach (($request->file('documents') ?? []) as $index => $document) {
                    $medical_document_category_key = $request_documents[$index]['medical_document_category_key'] ?? null;
                    $document = $document['file'];
                    $d = [
                        'file' => $document, // l’objet UploadedFile
                        'size' => $document->getSize(),
                        'name' => $document->getClientOriginalName(),
                        'mime_type' => $document->getMimeType(),
                    ];
                    if (!$storageService->checkSize($document->getSize(), $central_patient)) {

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
                                'central_patient_id' => $central_patient_id,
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
                    $final_name = $document->getClientOriginalName();

                    try {
                        $document_creator = new CreateDocument($central_patient->id, $d, $final_name, $request,
                            $medical_document_category_key);
                        $result = $document_creator->execute();

                        if ($result['success']) {
                            $uploaded_doc = $result['data']['document'];
                            $uploaded_documents[] = $result['data']['document']->toArray();
                            ShareDocumentWithPatientJob::dispatch(
                                $uploaded_doc,
                                $tenant_id,
                                $consultation->patient->id,
                                $batch_uuid,
                                $central_doctor->id,
                                $central_doctor->tenant_doctor_id ?? null,
                                $medical_document_category_key ?? 'parapharmacy_medicines'
                            );
                            $flag = true;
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
     * @OA\Post (
     *   path="/api/tenant/prescriptions/{patient_id}/share-documents",
     *   summary="share a medical documents",
     *   tags={"PrescriptionDocument"},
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
    public function shareDocumentPrescription(
        $patient_id,
        Request $request,
        StorageService $storageService
    ): \Symfony\Component\HttpFoundation\Response {


        $rules = [
            'documents' => 'required|array',
            'documents.*.file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,xlt,png,jpeg,jpg,dcm,DCM',
            'documents.*.name' => 'required|string',
            'documents.*.size' => 'required|numeric',
            'documents.*.mime_type' => 'required|string',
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
        $flag = false;
        if ($central_patient) {

            $user = Auth::user();
            $uploaded_documents = [];
            $batch_uuid = Str::uuid();

            $tenant_id = tenant('id');
            $central_doctor = CentralDoctor::where([
                ['tenant_doctor_id', $user->id], ['tenant_id', $tenant_id]
            ])->first();
            if ($central_doctor) {
                $request_documents = $request->input('documents', []);
                foreach (($request->file('documents') ?? []) as $index => $document) {
                    $medical_document_category_key = $request_documents[$index]['medical_document_category_key'] ?? null;
                    $document = $document['file'];
                    $d = [
                        'file' => $document, // l’objet UploadedFile
                        'size' => $document->getSize(),
                        'name' => $document->getClientOriginalName(),
                        'mime_type' => $document->getMimeType(),
                    ];
                    if (!$storageService->checkSize($document->getSize(), $central_patient)) {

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
                                'central_patient_id' => $central_patient_id,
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
                    $final_name = $document->getClientOriginalName();

                    try {
                        $document_creator = new CreateDocument($central_patient->id, $d, $final_name, $request,
                            $medical_document_category_key);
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
                                $medical_document_category_key ?? 'parapharmacy_medicines'
                            );
                            $flag = true;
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


}
