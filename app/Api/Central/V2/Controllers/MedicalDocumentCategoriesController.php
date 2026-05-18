<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\MedicalDocumentCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Storage;
use Symfony\Component\HttpFoundation\Response;

class MedicalDocumentCategoriesController extends Controller
{
    /**
     * Create a new ExamController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:repositories-list|repositories-create|repositories-edit|repositories-delete',
            ['only' => ['index', 'store']]);
        $this->middleware('permission:repositories-create', ['only' => ['create', 'store', 'import']]);
        $this->middleware('permission:repositories-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:repositories-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/medical-document-categories",
     *   tags={"BACKOFFICE"},
     *   summary="Get medical document categories",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function index(Request $request): Response
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $keyword = $request->query('keyword');

        $medical_document_categories = MedicalDocumentCategory::query()
            ->where('is_active', true);
        if ($keyword) {
            $medical_document_categories->where(DB::raw("CONCAT(name_fr, ' ', name_en, ' ', name_ar)"), 'ILIKE',
                "%{$keyword}%");
        }

        $medical_document_categories = $medical_document_categories
            ->orderBy($order_by, $order)
            ->paginate($offset, ['*'], 'page', $page);

        $data = array_merge($medical_document_categories->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Get(
     *   path="/api/backoffice/medical-document-categories/{id}",
     *   summary="get medical-document-categories",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="medical-document-categories id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @return Response
     */
    public function show(int $id): Response
    {
        $medical_document_category = MedicalDocumentCategory::find($id);
        if (!$medical_document_category) {
            return ResponseBuilder::asError(404)->withMessage('medical_document_category_not_found')->build();
        }

        return ResponseBuilder::asSuccess()->withData($medical_document_category->toArray())->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/medical-document-categories",
     *   summary="Add medical document categories",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="medical document categories object",
     *         @OA\JsonContent(ref="#/components/schemas/MedicalDocumentCategoryRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */

    public function store(Request $request): Response
    {
        $rules = [
            'name_en' => 'required|string|max:255',
            'name_fr' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'path' => 'nullable|image|mimes:svg|max:2048', // 2MB
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withData((array) $v->errors())->build();
        }

        $medical_document_category = new MedicalDocumentCategory();

        if ($request->hasFile('path')) {
            $file = $request->file('path');
            $timestamp = Carbon::now()->timestamp;
            $file_name = $file->getClientOriginalName();
            $environment = app()->environment();
            $path = Storage::putFile(
                "backoffice/uploads/medical-document-categories/{$file_name}-{$environment}-{$timestamp}",
                $file
            );
            $medical_document_category->path = $path;
            $medical_document_category->file_name = $file_name;
        }

        $medical_document_category->name_en = $request->input('name_en');
        $medical_document_category->name_fr = $request->input('name_fr');
        $medical_document_category->name_ar = $request->input('name_ar');
        $medical_document_category->save();

        return ResponseBuilder::asSuccess()
            ->withHttpCode(201)
            ->withMessage('medical_document_category_created_successfully')
            ->withData($medical_document_category->toArray())
            ->build();
    }

    /**
     * @OA\Put(
     *   path="/api/backoffice/medical-document-categories/{id}",
     *   summary="Update a medical-document-categories",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *       name="id",
     *       in="path",
     *       required=true,
     *       description="medical-document-category ID",
     *       @OA\Schema(type="string")
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Speciality object",
     *         @OA\JsonContent(ref="#/components/schemas/MedicalDocumentCategoryRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     *
     * @param  Request  $request
     * @param  string  $id
     * @return Response
     */
    public function update(Request $request, string $id): Response
    {
        $medical_document_category = MedicalDocumentCategory::find($id);
        if (!$medical_document_category) {
            return ResponseBuilder::asError(404)
                ->withMessage('medical_document_category_not_found')
                ->build();
        }
        $rules = [
            // 'name_en' => 'string',
            // 'name_fr' => 'sometimes|required|string|max:255',
            // 'name_ar' => 'sometimes|required|string|max:255',
            'path' => 'nullable|image|mimes:svg|max:2048',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)
                ->withData((array)$v->errors())
                ->build();
        }

        if ($request->hasFile('path')) {
            if (Storage::exists($medical_document_category->path)) {
                Storage::delete($medical_document_category->path);
            }

            $file = $request->file('path');
            $timestamp = Carbon::now()->timestamp;
            $file_name = $file->getClientOriginalName();
            $environment = app()->environment();
            $path = Storage::putFile(
                "backoffice/uploads/medical-document-categories/{$file_name}-{$environment}-{$timestamp}",
                $file
            );

            $medical_document_category->path = $path;
            $medical_document_category->file_name = $file_name;

            $medical_document_category->save();
        }

        // $medical_document_category->name_en = $request->input('name_en');
        // $medical_document_category->name_fr = $request->input('name_fr');
        // $medical_document_category->name_ar = $request->input('name_ar');


        return ResponseBuilder::asSuccess()
            ->withMessage('medical_document_category_updated_successfully')
            ->withData($medical_document_category->toArray())
            ->build();
    }


    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/medical-document-categories/{id}",
     *   summary="delete medical-document-categories",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="medical-document-categories id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @return Response
     */
    public function destroy(int $id): Response
    {
        $medical_document_category = MedicalDocumentCategory::find($id);
        if (!$medical_document_category) {
            return ResponseBuilder::asError(404)->withMessage('medical_document_category_not_found')->build();
        }

        if (Storage::exists($medical_document_category->path)) {
            Storage::delete($medical_document_category->path);
        }
        $medical_document_category->delete();
        return ResponseBuilder::success(['message' => 'medical_document_category_deleted_successfully']);
    }
}
