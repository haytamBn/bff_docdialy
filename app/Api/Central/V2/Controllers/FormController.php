<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\Form;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use OpenApi\Annotations as OA;
use Symfony\Component\HttpFoundation\Response;

class FormController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:forms-list|forms-create|forms-edit|forms-delete', ['only' => ['index', 'store', 'get']]);
        $this->middleware('permission:forms-create', ['only' => ['create', 'store', 'cloneForm']]);
        $this->middleware('permission:forms-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:forms-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/forms",
     *   summary="Add Form",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Form object",
     *         @OA\JsonContent(ref="#/components/schemas/FormRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function store(Request $request)
    {
        $rules = [
            'name' => 'required|string',
            'json' => 'required|json',
            'active' => 'boolean',
            'parent_id' => 'integer',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $form = new Form($request->all());
        $form->save();
        $form->refresh();

        return ResponseBuilder::success($this->toArray($form));
    }

    /**
     * Transform the resource into an array.
     *
     * @param Form $form
     * @return array
     */
    public function toArray(Form $form)
    {
        return [
            'id' => $form->id,
            'name' => $form->name,
            'json' => $form->json,
            'mockup' => $form->mockup,
            'active' => $form->active,
            'parent_id' => $form->parent_id,
        ];
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/forms/{id}",
     *   summary="Update Form",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Form id"
     *     ),
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="Form object",
     *         @OA\JsonContent(ref="#/components/schemas/FormRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function update(Request $request, $id)
    {
        $rules = [
            'name' => 'string',
            'json' => 'json',
            'active' => 'boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $form = Form::find($id);
        if (!$form) return ResponseBuilder::asError(404)->withMessage('Form not found')->build();

        $form->update($request->all());

        return ResponseBuilder::success($this->toArray($form));
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/forms/",
     *   summary="Get a list of all forms, using some filters",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="mockup",
     *         in="query",
     *         required=false,
     *         description="boolean, if defined filters only the wanted groupe"
     *     ),
     *     @OA\Parameter(
     *         name="active",
     *         in="query",
     *         required=false,
     *         description="boolean, if defined filters only the wanted groupe"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function list(Request $request)
    {
        $offset = $request->query('offset', 1);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $forms = Form::query();
        if ($request->exists('mockup')) {
            $forms = $forms->where('mockup', $request->mockup);
        }
        if ($request->exists('active')) {
            $forms = $forms->where('active', $request->active);
        }

        if ($request->has('keyword') && $request->filled('keyword')) {
            $forms = $forms->where(
                'name',
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $listForms = $forms->paginate($offset, ['*'], 'page', $page);
        foreach ($listForms as $key => $form) {
            $listForms[$key] = $this->toArray($form);
        }

        $data = array_merge($listForms->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    public function paginate($items, $perPage = 5, $page = null, $options = [])
    {
        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);
        $items = $items instanceof SupportCollection ? $items : SupportCollection::make($items);
        return new LengthAwarePaginator($items->forPage($page, $perPage)->values(), $items->count(), $perPage, $page, $options);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/forms/with_children",
     *   summary="Get a paginated list of all forms, with children.",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="mockup",
     *         in="query",
     *         required=false,
     *         description="boolean, if defined filters only the wanted groupe"
     *     ),
     *     @OA\Parameter(
     *         name="active",
     *         in="query",
     *         required=false,
     *         description="boolean, if defined filters only the wanted groupe"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function listWithChildren(Request $request)
    {
        // $forms = Form::query();
        // if ($request->exists('mockup')) { $forms = $forms->where('mockup', $request->mockup); }
        // if ($request->exists('active')) { $forms = $forms->where('active', $request->active); }

        // $forms = $forms->get();
        // $forms->map(function ($item, $key) {
        // return $this->toArray($item);
        // });

        // return ResponseBuilder::success($forms);


        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $forms = Form::where('mockup', true)->orderBy($order_by, $order);
        $listForms = [];
        // if ($request->has('keyword')) {
        // $invoices = $invoices->where(
        // DB::raw("CONCAT(reference, ' ', status)"),
        // 'ILIKE',
        // "%" . $request->keyword . "%"
        // );
        // }
        foreach ($forms->get() as $form) {
            $listForms[] = [
                'form' => $this->toArray($form),
                'children' => $this->toArrayWithChildren($form)
            ];
        }
        $invoices = $this->paginate($listForms, $offset, $page);

        $data = array_merge($invoices->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/forms/{id}",
     *   summary="Get form by id",
     *   tags={"BACKOFFICE"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Form id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function get($id)
    {
        $form = Form::find($id);
        if (!$form) return ResponseBuilder::asError(404)->withMessage('Form not found')->build();

        return ResponseBuilder::success($this->toArray($form));
    }

    /**
     * Transform the resource into an array.
     *
     * @param Form $form
     * @return array
     */
    public function toArrayWithChildren(Form $form)
    {
        $form_children = Form::where('parent_id', $form->id)->get();

        if (count($form_children) == 0) {
            return [];
        } else {
            $children = [];
            foreach ($form_children as $child) {
                $children[] = [
                    "form" => $this->toArray($child),
                    // "children" => $this->toArrayWithChildren($child)
                ];
            }

            return $children;
        }
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/forms/{id}/clone",
     *   summary="clone form by id",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(name="id",in="path",required=true,description="Form id"),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $id
     * @return Response
     */
    public function cloneForm($id): Response
    {
        $form = Form::find($id);
        if ($form) {
            $newForm = $form->replicate();
            $newForm->created_at = Carbon::now();
            $newForm->name = $form->name . '-duplicate';
            $newForm->updated_at = Carbon::now();
            $newForm->save();
            return ResponseBuilder::success($this->toArray($newForm));
        }
        return ResponseBuilder::asError(404)->withMessage('form_not_found')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/forms/{id}",
     *   summary="Delete Form",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Form id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function destroy($id)
    {
        $form = Form::find($id);
        if (!$form) return ResponseBuilder::asError(404)->withMessage('Form not found')->build();


        $form->delete();
        return ResponseBuilder::success();
    }

    /**
     *
     * @OA\POST(
     *   path="/api/backoffice/form/{id}/assign",
     *   summary="Duplicate a form then Assign it to a User",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Form id"
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="User id",
     *         required=true,
     *         @OA\Property(property="user_id", type="boolean")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Cabinet id",
     *         required=true,
     *         @OA\Property(property="cabinet_id", type="boolean")
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function assign(Request $request, $id)
    {
        $form = Form::find($id);
        if (!$form) return ResponseBuilder::asError(404)->withMessage('Form not found')->build();

        if (!$request->exists('user_id')) return ResponseBuilder::asError(404)->withMessage('User_id not provided')->build();

        $lastCopie = Form::where('name', 'LIKE', "{$form->name}%")->latest()->first();
        $name_exploded = explode('- Copy', $lastCopie->name);
        if ($lastCopie) $num = max(1, intval(end($name_exploded)));

        $copy = new Form();
        $copy->name = explode('- Copy', $form->name)[0] . " - Copy {$num}";
        $copy->json = $form->json;
        $copy->mockup = false;
        $copy->active = true;
        $copy->parent_id = $form->id;
        $copy->save();

        $cabinet = Cabinet::find($request->cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::error(404);
        } else {
            $tenant = \Tenancy::find($cabinet->tenant_id);
            $user = $tenant->run(function ($tenant) use ($request, $copy, $form) {
                $tenant_user = User::find($request->user_id);
                $tenant_user->form = $copy->toArray();
                $tenant_user->form_name = $form->name;
                $tenant_user->form_id = $copy->id;
                $tenant_user->save();
                return $tenant_user;
            });
        }
        return ResponseBuilder::success($user->toArray());
    }

    /**
     *
     * @OA\POST(
     *   path="/api/backoffice/form/{id}/duplicate",
     *   summary="Duplicate a Form",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Form id"
     *     ),
     *     @OA\Parameter(
     *         name="mockup",
     *         in="query",
     *         required=false,
     *         description="boolean"
     *     ),
     *     @OA\Parameter(
     *         name="active",
     *         in="query",
     *         required=false,
     *         description="boolean"
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Mockup or not",
     *         required=true,
     *         @OA\Property(property="mockup", type="boolean")
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function duplicate(Request $request, $id)
    {
        $form = Form::find($id);
        if (!$form) return ResponseBuilder::asError(404)->withMessage('Form not found')->build();

        $lastCopie = Form::where('name', 'LIKE', "{$form->name}%")->latest()->first();
        $name_exploded = explode('- Copy', $lastCopie->name);
        if ($lastCopie) $num = intval(end($name_exploded)) + 1;

        $copy = new Form();
        $copy->name = explode('- Copy', $form->name)[0] . " - Copy {$num}";
        $copy->json = $form->json;
        $copy->mockup = $request->get('mockup', false);
        $copy->active = $request->get('active', $form->active);
        $copy->parent_id = $form->parent_id;
        $copy->save();

        return ResponseBuilder::success($this->toArray($copy));
    }

    /**
     *
     * @OA\POST(
     *   path="/api/backoffice/forms/documents/upload",
     *   summary="upload image for form",
     *   tags={"BACKOFFICE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function uploadDocument(Request $request): Response
    {
        $rules = [
            'file' => 'required|mimes:png,jpeg,jpg,gif,bmp,webp,tiff,svg',
            'name' => 'required_with:file|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if (!$request->hasFile('file') || !$request->file('file')->isValid()) {
            return ResponseBuilder::asError(404)->withMessage('invalid_document_upload')->build();
        }

        $file = $request->file("file");
        $environment = app()->environment();
        $connected_user_id = auth('central-api')->id();
        $timestamp = Carbon::now()->getTimestamp();
        $uniqueId = Str::uuid();
        $path = "users/$connected_user_id/forms/$environment-$uniqueId-$timestamp";
        $file_name = $request->input("name");

        $upload_result = \Storage::putFileAs($path, $file, $file_name);

        if (!$upload_result) {
            return ResponseBuilder::asError(500)->withMessage('document_upload_failed')->build();
        }

        $data = $path . '/' . $file_name;

        return ResponseBuilder::success(['file_path' => $data]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/forms/documents/download",
     *   summary="upload image for form",
     *   tags={"BACKOFFICE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function downloadDocument(Request $request): Response
    {
        $rules = [
            'file_path' => 'required|string',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $file_path = $request->query('file_path');
        if (Storage::exists($file_path)) {
            $temp_url = Storage::temporaryUrl($file_path, now()->addSeconds(3600));

            return ResponseBuilder::success(['path' => $temp_url]);
        }

        return ResponseBuilder::asError(404)->withMessage('file_not_found')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/forms/documents/delete",
     *   summary="upload image for form",
     *   tags={"BACKOFFICE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function deleteDocument(Request $request): Response
    {
        $rules = [
            'file_path' => 'required|string',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $file_path = $request->query('file_path');
        if (Storage::exists($file_path)) {
            Storage::delete($file_path);

            return ResponseBuilder::success(['message' => 'file_deleted_successfully']);
        }

        return ResponseBuilder::asError(404)->withMessage('file_not_found')->build();
    }

}
