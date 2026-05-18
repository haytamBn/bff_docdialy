<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\ExternalDoctorSharingOtpMailJob;
use App\Jobs\RequestAccessExpiredDocsMailJob;
use App\Models\Central\ExternalDoctorSharingToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class ExternalDocumentController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Website External Doctors",
 *     description="API Endpoints of External Doctors"
 * )
 */
class ExternalDocumentController extends Controller
{

    /**
     *
     * @OA\Post(
     *   path="/api/website/external-documents/{token}/validate-access",
     *   summary="Validate access with token and doctor name and document count",
     *   description="Validates the access token and checks doctor name and document count",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="token",
     *         in="path",
     *         required=true,
     *         description="Unique sharing token"
     *     ),
     *   @OA\RequestBody(
     *     required=false,
     *     @OA\JsonContent(
     *       @OA\Property(property="doctor_name", type="string", description="Doctor's full name to validate", example="Dr. John Smith"),
     *       @OA\Property(property="number_of_docs", type="integer", description="Expected number of documents", example=5)
     *     )
     *   ),
     *   @OA\Response(response=200, description="Validation successful"),
     *   @OA\Response(response=400, description="Invalid doctor name or document count"),
     *   @OA\Response(response=401, description="Invalid or missing access token"),
     *   @OA\Response(response=403, description="Token expired"),
     *   @OA\Response(response=404, description="Invalid token"),
     * )
     */
    public function validateAccess(Request $request, $token)
    {
        $rules = [
            'doctor' => 'required|string',
            'patient' => 'required|string',
            'documents' => 'required|integer|min:1',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::asError(422)->withMessage('validation_failed')->withData($validator->errors()->messages())->build();
        }

        $doctorName = $request->input('doctor');
        $patientName = $request->input('patient');
        $numberOfDocs = $request->input('documents');

        $sharing_token = ExternalDoctorSharingToken::where('token', $token)->first();

        if (!$sharing_token) {
            return ResponseBuilder::asError(404)->withMessage('invalid_token')->build();
        }

        $patient = $sharing_token->centralPatient;

        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        $expectedPatientName = $patient->first_name . ' ' . $patient->last_name;
        if ($patientName && strtolower(trim($patientName)) !== strtolower(trim($expectedPatientName))) {
            return ResponseBuilder::asError(400)->withMessage('invalid_patient_name')->build();
        }

        $expectedDoctorName = $sharing_token->first_name . ' ' . $sharing_token->last_name;
        if ($doctorName && strtolower(trim($doctorName)) !== strtolower(trim($expectedDoctorName))) {
            return ResponseBuilder::asError(400)->withMessage('invalid_doctor_name')->build();
        }

        $actualDocCount = $sharing_token->documents()->count();
        if ($numberOfDocs && (int) $numberOfDocs !== $actualDocCount) {
            return ResponseBuilder::asError(400)->withMessage('invalid_document_count')->build();
        }

        return ResponseBuilder::success([
            'valid' => true,
            'doctor_name' => $expectedDoctorName,
            'patient_name' => $expectedPatientName,
            'document_count' => $actualDocCount,
            'expires_at' => $sharing_token->expires_at,
        ]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/website/external-documents/{token}",
     *   summary="Get shared documents for an external doctor",
     *   description="Retrieve documents shared with an external doctor. Automatically sends OTP if no valid access token is provided.",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="token",
     *         in="path",
     *         required=true,
     *         description="Unique sharing token"
     *     ),
     *   @OA\Parameter(
     *         name="external_doctor_access_token",
     *         in="header",
     *         required=false,
     *         description="Access token obtained after OTP verification"
     *     ),
     *   @OA\Response(response=200, description="Documents retrieved successfully"),
     *   @OA\Response(response=201, description="OTP sent successfully"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Access token required or invalid"),
     *   @OA\Response(response=403, description="Token expired"),
     *   @OA\Response(response=404, description="Invalid token"),
     * )
     * @param  Request  $request
     * @param  string  $token
     * @return Response
     */
    public function show(Request $request, $token): Response
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');

        $sharing_token = ExternalDoctorSharingToken::where('token', $token)->first();

        if (!$sharing_token) {
            return ResponseBuilder::asError(404)->withMessage('invalid_token')->build();
        }

        if ($sharing_token->isExpired()) {
            return ResponseBuilder::asError(403)->withMessage('token_expired')->build();
        }

        $accessToken = $request->header('External-Doctor-Access-Token');
        if (!$accessToken || $sharing_token->access_token !== $accessToken || !$sharing_token->isAccessTokenValid()) {
            // If no valid access token, send OTP automatically if not already sent
            if (!$sharing_token->otp_code || $sharing_token->isOtpExpired()) {
                $sharing_token->setOtp();

                ExternalDoctorSharingOtpMailJob::dispatch([
                    'to' => $sharing_token->email,
                    'doctor_name' => $sharing_token->first_name . ' ' . $sharing_token->last_name,
                    'otp_code' => $sharing_token->otp_code,
                ]);

                return ResponseBuilder::asSuccess()
                    ->withMessage('otp_sent_successfully')
                    ->withData([
                        'otp_resend_countdown' => $sharing_token->getOtpResendCountdown()
                    ])
                    ->build();
            }

            return ResponseBuilder::asError(401)
                ->withMessage('access_token_required')
                ->withData([
                    'otp_resend_countdown' => $sharing_token->getOtpResendCountdown()
                ])
                ->build();
        }

        $patient = $sharing_token->centralPatient;
        $speciality = $sharing_token->speciality;

        $documents = $sharing_token->documents()
            ->paginate($offset, ['*'], 'page', $page);
        $documents->getCollection()->transform(fn($doc) => $doc->toExternalDoctorArray());

        $data = array_merge($documents->toArray(), [
            'doctor' => [
                'doctor_name' => $sharing_token->first_name . ' ' . $sharing_token->last_name,
                'doctor_email' => $sharing_token->email,
                'doctor_speciality' => $speciality->name_fr ?? null,
                'expires_at' => $sharing_token->expires_at,
            ],
            'patient' => [
                'first_name' => $patient->first_name,
                'last_name' => $patient->last_name,
                'gender' => $patient->gender,
            ],
            'order_by' => $order_by,
            'time' => time()
        ]);

        return ResponseBuilder::success($data);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/website/external-documents/{token}/verify-otp",
     *   summary="Verify OTP and get access token",
     *   description="Verify the OTP code and generate a 1-hour access token for document viewing",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="token",
     *         in="path",
     *         required=true,
     *         description="Unique sharing token"
     *     ),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"otp_code"},
     *       @OA\Property(property="otp_code", type="string", description="6-digit OTP code", example="123456")
     *     )
     *   ),
     *   @OA\Response(response=200, description="OTP verified successfully"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Token expired or invalid OTP"),
     *   @OA\Response(response=404, description="Invalid token"),
     * )
     */
    public function verifyOtp(Request $request, $token)
    {
        $sharing_token = ExternalDoctorSharingToken::where('token', $token)->first();

        if (!$sharing_token) {
            return ResponseBuilder::asError(404)->withMessage('invalid_token')->build();
        }

        if ($sharing_token->isExpired()) {
            return ResponseBuilder::asError(403)->withMessage('token_expired')->build();
        }

        if (!$sharing_token->verifyOtp($request->input('otp_code'))) {
            return ResponseBuilder::asError(403)->withMessage('invalid_otp')->build();
        }

        $accessToken = $sharing_token->generateAccessToken();

        return ResponseBuilder::success([
            'access_token' => $accessToken,
            'expires_at' => $sharing_token->access_token_expires_at,
        ]);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/website/external-documents/{token}/resend-otp",
     *   summary="Resend OTP code",
     *   description="Resend OTP code to the external doctor's email. Can only be used once per minute.",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="token",
     *         in="path",
     *         required=true,
     *         description="Unique sharing token"
     *     ),
     *   @OA\Response(response=200, description="OTP resent successfully"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=403, description="Token expired or resend not allowed yet"),
     *   @OA\Response(response=404, description="Invalid token"),
     * )
     */
    public function resendOtp(Request $request, $token)
    {
        $sharing_token = ExternalDoctorSharingToken::where('token', $token)->first();

        if (!$sharing_token) {
            return ResponseBuilder::asError(404)->withMessage('invalid_token')->build();
        }

        if ($sharing_token->isExpired()) {
            return ResponseBuilder::asError(403)->withMessage('token_expired')->build();
        }

        if (!$sharing_token->canResendOtp()) {
            return ResponseBuilder::asError(403)
                ->withMessage('resend_not_allowed_yet')
                ->withData([
                    'otp_resend_countdown' => $sharing_token->getOtpResendCountdown()
                ])
                ->build();
        }

        $sharing_token->setOtp();

        ExternalDoctorSharingOtpMailJob::dispatch([
            'to' => $sharing_token->email,
            'doctor_name' => $sharing_token->first_name . ' ' . $sharing_token->last_name,
            'otp_code' => $sharing_token->otp_code,
        ]);

        return ResponseBuilder::asSuccess()
            ->withMessage('otp_resent_successfully')
            ->withData([
                'otp_resend_countdown' => $sharing_token->getOtpResendCountdown()
            ])
            ->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/website/external-documents/{token}/request-access",
     *   summary="Request access to expired shared documents",
     *   description="Allows an external doctor to request new access after a token has expired. Sends an email to the patient.",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="token",
     *         in="path",
     *         required=true,
     *         description="Unique sharing token"
     *     ),
     *   @OA\Response(response=200, description="Access request sent successfully"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Token not yet expired"),
     *   @OA\Response(response=404, description="Invalid token or patient not found"),
     * )
     * @param  Request  $request
     * @param  string  $token
     * @return Response
     */
    public function requestAccess(Request $request, $token)
    {
        $sharing_token = ExternalDoctorSharingToken::where('token', $token)->first();

        if (!$sharing_token) {
            return ResponseBuilder::asError(404)->withMessage('invalid_token')->build();
        }

        if (!$sharing_token->isExpired()) {
            return ResponseBuilder::asError(403)->withMessage('token_not_yet_expired')->build();
        }

        $patient = $sharing_token->centralPatient;

        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        $document_names = implode(', ', $sharing_token->documents()->pluck('document_name')->toArray());

        $email_details = [
            'to' => $patient->email,
            'doctor_name' => $sharing_token->first_name . ' ' . $sharing_token->last_name,
            'patient_name' => $patient->first_name . ' ' . $patient->last_name,
            'document_names' => $document_names,
        ];

        RequestAccessExpiredDocsMailJob::dispatch($email_details);

        return ResponseBuilder::asSuccess()
            ->withMessage('access_request_sent_successfully')
            ->build();
    }
}
