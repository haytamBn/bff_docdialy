<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\SendHelpDeskMailJob;
use App\Models\Central\SupportRequest;
use App\Models\Central\SupportResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class SupportResponseController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:helpcenter-list|helpcenter-create|helpcenter-edit|helpcenter-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:helpcenter-create', ['only' => ['store']]);
        $this->middleware('permission:helpcenter-edit', ['only' => ['update', 'patch']]);
        $this->middleware('permission:helpcenter-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/support-responses/{id}",
     *   summary="show support responses v2",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support-responses id"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function show($id): \Symfony\Component\HttpFoundation\Response
    {
        $support_response = SupportResponse::find($id);
        if (!$support_response) {
            return ResponseBuilder::asError(404)->withMessage('support_response_not_found')->build();
        }

        return ResponseBuilder::success($support_response->backofficeToArray());
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/support-responses",
     *   summary="Add support responses",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="SupportResponse object",
     *         @OA\JsonContent(ref="#/components/schemas/SupportResponseRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'user_id' => 'required|integer|exists:users,id',
            'support_request_id' => 'required|integer|exists:support_requests,id',
            'response' => 'required|string'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $support_request = SupportRequest::with('central_doctor')->find($request->support_request_id);
        if ($support_request) {
            $support_request->assigned_to = $request->user_id;
            $support_request->save();
        }

        $support_response = new SupportResponse();
        $support_response->user_id = $request->user_id;
        $support_response->support_request_id = $request->support_request_id;
        $support_response->response = $request->response;
        $support_response->save();

        $doctor_name = ($support_request->doctor_first_name ?? null) . ' ' . ($support_request->doctor_last_name ?? null);
        $ticket_number = $support_request->id;
        $response = $support_response->response;
        $doctor_email = optional($support_request->central_doctor)->email ?? null;

        $details = [
            'ticket_number' => $ticket_number,
            'doctor_name' => $doctor_name,
            'response' => $response,
            'to' => $doctor_email
        ];

        if ($doctor_email) {
            SendHelpDeskMailJob::dispatch($details, 'email_ticket_response');
        }

        return ResponseBuilder::success($support_response->backofficeToArray());
    }

    /**
     * @OA\Put(
     *   path="/api/backoffice/support-responses/{id}",
     *   summary="Update support responses",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support response id"
     *     ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="support response object",
     *         @OA\JsonContent(ref="#/components/schemas/SupportResponseRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function update(Request $request, $id): \Symfony\Component\HttpFoundation\Response
    {
        $support_response = SupportResponse::find($id);
        if (!$support_response) {
            return ResponseBuilder::asError(404)->withMessage('support_response_not_found')->build();
        }

        $rules = [
            'user_id' => 'required|integer|exists:users,id',
            'response' => 'nullable|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $support_request = SupportRequest::find($request->support_request_id);
        if ($support_request) {
            $support_request->assigned_to = $request->user_id;
            $support_request->save();
        }

        if ($request->has('response') && $request->filled('response')) {
            $support_response->response = $request->response;
        }

        $support_response->user_id = $request->user_id;
        $support_response->save();

        return ResponseBuilder::success($support_response->backofficeToArray());
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/support-responses/{id}",
     *   summary="delete support-response",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support-response id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function destroy($id): \Symfony\Component\HttpFoundation\Response
    {
        $support_response = SupportResponse::find($id);
        if (!$support_response) {
            return ResponseBuilder::asError(404)->withMessage('support_response_not_found')->build();
        }

        if ($support_response->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('support_response_deleted_successfully')->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_the_care_and_act.')->build();
    }
}
