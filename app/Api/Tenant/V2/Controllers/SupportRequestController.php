<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\SendHelpDeskMailJob;
use App\Models\Central\SupportRequest;
use App\Models\Central\SupportRequestDocument;
use App\Models\Central\SupportResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class SupportRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     */
    public function __construct()
    {
    }


    /**
     *
     *
     * @OA\Get(
     *   path="/api/tenant/support-requests",
     *   summary="get list of support requests of connected user",
     *   tags={"SUPPORTREQUEST"},
     *      @OA\Parameter(
     *          name="keyword",
     *          in="query",
     *          required=false,
     *          description="search by keyword"
     *      ),
     *     @OA\Parameter(
     *           name="status",
     *           in="query",
     *           required=false,
     *           description="filter by status"
     *       ),
     *      @OA\Parameter(
     *            name="category",
     *            in="query",
     *            required=false,
     *            description="filter by category"
     *        ),
     *       @OA\Parameter(
     *             name="priority",
     *             in="query",
     *             required=false,
     *             description="filter by priority"
     *         ),
     *        @OA\Parameter(
     *              name="tenant_doctor_id",
     *              in="query",
     *              required=false,
     *              description="filter by tenant_doctor_id"
     *          ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function index(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $tenant_id = tenant('id');
        $connected_user = Auth::id();

        $support_requests = SupportRequest::query()
            ->where('tenant_id', $tenant_id)->where('tenant_doctor_id', $connected_user);

        if ($request->has('tenant_doctor_id') && $request->filled('tenant_doctor_id')) {
            $support_requests = $support_requests->where('tenant_doctor_id', $request->tenant_doctor_id);
        }

        if ($request->has('keyword') && $request->filled('keyword')) {
            $support_requests = $support_requests->where('object', 'ILIKE', "%" . $request->keyword . "%");
        }

        if ($request->has('priority') && $request->filled('priority')) {
            $support_requests = $support_requests->where('priority', $request->priority);
        }

        if ($request->has('category') && $request->filled('category')) {
            $support_requests = $support_requests->where('category', $request->category);
        }

        if ($request->has('status') && $request->filled('status')) {
            $support_requests = $support_requests->where('status', $request->status);
        }

        $listSupportRequests = $support_requests->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($listSupportRequests as $key => $support_request) {
            $listSupportRequests[$key] = $support_request->toArray();
        }

        $data = array_merge($listSupportRequests->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/support-requests/{id}",
     *   summary="show support requests v2",
     *   tags={"SUPPORTREQUEST"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support-requests id"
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
        $support_request = SupportRequest::find($id);
        if (!$support_request) {
            return ResponseBuilder::asError(404)->withMessage('support_request_not_found')->build();
        }

        return ResponseBuilder::success($support_request->toArray());
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/support-requests",
     *   summary="Add support request",
     *   tags={"SUPPORTREQUEST"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="SupportRequest object",
     *         @OA\JsonContent(ref="#/components/schemas/SupportRequestRequest")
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
            'category' => 'required|string|in:technical_issues,usage_questions,account_issues,feedback_and_improvements,billing_and_subscription,general_support',
            'priority' => 'required|in:low,medium,high',
            'object' => 'required|string',
            'description' => 'nullable|string',
            'documents' => 'nullable|array|max:3',
            'documents.*.file' => 'nullable|mimes:png,jpeg,jpg,dcm,DCM',
            'documents.*.name' => 'required_with:documents.*.file|string',
            'documents.*.size' => 'required_with:documents.*.file|numeric|max:10485760',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $tenant_id = tenant('id');
        $connected_user = Auth::user();

        $support_request = new SupportRequest();
        $support_request->category = $request->category;
        $support_request->priority = $request->priority;
        $support_request->tenant_id = $tenant_id;
        $support_request->tenant_doctor_id = $connected_user->id;
        $support_request->doctor_first_name = $connected_user->first_name;
        $support_request->doctor_last_name = $connected_user->last_name;
        $support_request->object = $request->object;
        $support_request->description = $request->description ?? null;
        $support_request->save();

        $doctor_name = ($connected_user->first_name ?? null) . ' ' . ($connected_user->last_name ?? null);
        $ticket_number = $support_request->id;
        $mail = $connected_user->email;

        $details = [
            'ticket_number' => $ticket_number,
            'doctor_name' => $doctor_name,
            'to' => $mail
        ];
        if ($mail) {
            SendHelpDeskMailJob::dispatch($details, 'email_ticket_request');
        }

        if ($request->has('documents')) {
            $documents = $request->input('documents');
            $environment = app()->environment();

            foreach ($documents as $key => $file) {
                $file = $request->file("documents.$key.file");
                if ($file && $file->isValid()) {
                    $file_hash = hash_file('sha256', $file->getRealPath());
                    $uniqueId = Str::uuid();
                    $path = "$support_request->tenant_id/$support_request->tenant_doctor_id/support_requests/$support_request->id/$environment-$uniqueId";
                    $file_name = $request->input("documents.$key.name");
                    $upload_result = \Storage::putFileAs($path, $file, $file_name);
                    $public_url = Storage::url($upload_result);
                    $document = new SupportRequestDocument([
                        'support_request_id' => $support_request->id,
                        'name' => $request->input("documents.$key.name"),
                        'path' => $path,
                        'comment' => $request->input("documents.$key.comment"),
                        'size' => $request->input("documents.$key.size"),
                        'public_url' => $public_url,
                        'hash' => $file_hash,
                    ]);
                    $support_request->documents()->save($document);
                }
            }
        }

        return ResponseBuilder::success($support_request->toArray());
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/support-requests/{id}",
     *   summary="delete support-request",
     *   tags={"SUPPORTREQUEST"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support-request id"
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
        $tenant_id = tenant('id');
        $connected_user = Auth::id();

        $support_request = SupportRequest::where('id', $id)
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $connected_user)
            ->first();
        if (!$support_request) {
            return ResponseBuilder::asError(404)->withMessage('support_request_not_found')->build();
        }

        if ($support_request->status !== 'open') {
            return ResponseBuilder::asError(422)->withMessage('support_request_status_in_progress_or_closed')->build();
        }

        if ($support_request->documents()->exists()) {
            $documents = $support_request->documents()->get();
            foreach ($documents as $key => $document) {
                \Storage::delete($document->path);
                $document->delete();
            }
        }

        if ($support_request->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('support_request_deleted_successfully')->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_the_care_and_act.')->build();
    }

    /**
     * @OA\Delete(
     *   path="/api/tenant/support-request-documents/{id}",
     *   summary="delete attachments to support request document",
     *   tags={"SUPPORTREQUEST"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support request document id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function deleteSupportRequestDocument($id): \Symfony\Component\HttpFoundation\Response
    {
        $document = SupportRequestDocument::find($id);
        if (!$document) {
            return ResponseBuilder::asError(404)->withMessage('support_request_document_not_found')->build();
        }

        \Storage::delete($document->path);
        $document->delete();

        return ResponseBuilder::success(['message' => 'support_request_document_deleted_successfully']);
    }

    /**
     * @OA\Put(
     *   path="/api/tenant/support-responses/{id}/mark-as-viewed",
     *   summary="update column true",
     *   tags={"SUPPORTRESPONSE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function markAsViewed($id)
    {
        $support_response = SupportResponse::where('support_request_id', $id);
        if (!$support_response) {
            return ResponseBuilder::asError(404)->withMessage('support_responses_not_found')->build();
        }
        $support_response->update(['is_viewed_doctor' => true]);
        tenantCacheFlush('me');

        return ResponseBuilder::asSuccess(200)->withMessage('all_support_responses_marked_as_viewed_successfully.')->build();
    }

    /**
     *
     * @OA\Put( path="/api/tenant/support-requests/{id}",
     *   summary="update support-requests",
     *   tags={"SUPPORTREQUEST"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support-requests id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="SupportRequest  object",
     *         @OA\JsonContent(ref="#/components/schemas/SupportRequestRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function update($id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'category' => 'nullable|string|in:technical_issues,usage_questions,account_issues,feedback_and_improvements,billing_and_subscription,general_support',
            'priority' => 'nullable|in:low,medium,high',
            'object' => 'nullable|string',
            'description' => 'nullable|string',
            'documents' => 'nullable|array|max:3',
            'documents.*.file' => 'nullable|mimes:png,jpeg,jpg,dcm,DCM',
            'documents.*.name' => 'required_with:documents.*.file|string',
            'documents.*.size' => 'required_with:documents.*.file|numeric|max:10485760',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $tenant_id = tenant('id');
        $connected_user = Auth::id();

        $support_request = SupportRequest::where('id', $id)
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $connected_user)
            ->first();
        if (!$support_request) {
            return ResponseBuilder::asError(404)->withMessage('support_request_not_found')->build();
        }

        if ($support_request->status !== 'open') {
            return ResponseBuilder::asError(422)->withMessage('support_request_status_in_progress_or_closed')->build();
        }

        $support_request->update($request->only(['category', 'priority', 'object', 'description']));

        if ($request->has('documents')) {
            $existing_documents = $support_request->documents()->pluck('hash')->toArray();
            $documents = $request->input('documents');
            $environment = app()->environment();

            foreach ($documents as $key => $document) {
                $file = $request->file("documents.$key.file");
                if ($file && $file->isValid()) {
                    $file_hash = hash_file('sha256', $file->getRealPath());
                    if (!in_array($file_hash, $existing_documents, true)) {
                        $uniqueId = Str::uuid();
                        $path = "$support_request->tenant_id/$support_request->tenant_doctor_id/support_requests/$support_request->id/$environment-$uniqueId";
                        $file_name = $request->input("documents.$key.name");
                        $upload_result = \Storage::putFileAs($path, $file, $file_name);
                        $public_url = Storage::url($upload_result);

                        $supportRequestDocument = new SupportRequestDocument([
                            'support_request_id' => $support_request->id,
                            'name' => $request->input("documents.$key.name"),
                            'path' => $path,
                            'comment' => $request->input("documents.$key.comment"),
                            'size' => $request->input("documents.$key.size"),
                            'public_url' => $public_url,
                            'hash' => $file_hash,
                        ]);
                        $support_request->documents()->save($supportRequestDocument);
                    }
                }
            }
        }

        return ResponseBuilder::asSuccess(200)->withData($support_request->toArray())->build();
    }
}
