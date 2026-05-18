<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralPatientDocument;
use App\Services\CentralPatientDocument\Create as CreateDocument;
use App\Services\CentralPatientDocument\Destroy as DestroyDocument;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class CentralPatientDocumentController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Website",
 *     description="API Endpoints of website avatar patient"
 * )
 */
class CentralPatientDocumentController extends Controller
{

    /**
     * @OA\Get (
     *   path="/api/website/profiles/avatar",
     *   summary="get profile avatar",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return Response
     */
    public function index(): Response
    {
        $patient = Auth::user();
        $central_patientDocument = CentralPatientDocument::where('central_patient_id', $patient->id)
            ->where('type', 'avatar')
            ->first();
        return ResponseBuilder::asSuccess()->withData([
            'avtar_url' => $central_patientDocument && $central_patientDocument->public_url ? $central_patientDocument->getDownloadUrl(3600) : null
        ])->build();
    }

    /**
     * @OA\Post (
     *   path="/api/website/profiles/avatar",
     *   summary="store avatar",
     *   tags={"Website"},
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
    public function store(Request $request)
    {
        $rules = [
            'file' => 'required|mimes:png,jpeg,jpg',
            'file_name' => 'required',
            'size' => 'required|numeric|max:104857600', //100mb
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }
        $patient = Auth::user();
        $file_type = $request->file('file')->extension();

        if (!($file_type == 'png' || $file_type == 'jpeg' || $file_type == 'jpg')) {
            return ResponseBuilder::asError(422)->withMessage('profile_image_extension_no_valide')->build();
        }
        $central_patient_document = CentralPatientDocument::where('central_patient_id', $patient->id)
            ->where('type', 'avatar')
            ->first();

        if ($central_patient_document) {
            $document_delete = new DestroyDocument($central_patient_document->id,
                $central_patient_document->path . '/' . $central_patient_document->name, $request);
            $result = $document_delete->execute();
            if (!$result['success']) {
                return ResponseBuilder::asError(500)->withMessage([$result])->build();
            }

        }

        $document_creator = new CreateDocument($patient->id, $request);
        $result = $document_creator->execute();

        if ($result['success']) {
            return ResponseBuilder::asSuccess(200)->withData($result['data']['document']->toArray())->build();
        }
        return ResponseBuilder::asError(500)->withMessage([$result])->build();
    }
}
