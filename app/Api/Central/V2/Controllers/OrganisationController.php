<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Imports\ImportOrganisations;
use App\Models\Central\Organisation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class OrganisationController extends Controller
{
    /**
     * Create a new OrganisationController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:repositories-list|repositories-create|repositories-edit|repositories-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:repositories-create', ['only' => ['create', 'store', 'import']]);
        $this->middleware('permission:repositories-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:repositories-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/organisations",
     *   tags={"BACKOFFICE"},
     *   summary="Get Organisations",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function list(Request $request)
    {
        if ($request->query('country_id')) {

            $organisations = Organisation::where([
                [
                    "country_id", $request->query('country_id')
                ],
            ])->orderBy('created_at', 'desc')->get();
        } else {
            $organisations = Organisation::all();
        }
        $organisations = $organisations->map(function ($item, $key) {
            return $this->toArray($item);
        });
        return ResponseBuilder::success($organisations);
    }

    /**
     * @OA\Schema(
     *     schema="ImportOrganisationsRequest",
     *     type="object",
     *     title="Import organisations Request",
     *     required={"file"},
     *     properties={
     *         @OA\Property(property="file", type="file"),
     *     }
     * )
     * @OA\Post(
     *   path="/api/backoffice/organisations/import",
     *   summary="Import organisations",
     *   description="Import organisations",
     *   tags={"BACKOFFICE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Import organisations object",
     *         @OA\JsonContent(ref="#/components/schemas/ImportOrganisationsRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=404, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function import(Request $request)
    {
        $rules = [
            'file' => [
                'required', 'max:50000', function ($attribute, $value, $fail) {
                    if ($value->getClientOriginalExtension() != "xlsx") {
                        $fail(':attribute needs to be an xlsx file!');
                    }
                }
            ]
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        try {
            Excel::import(new ImportOrganisations(), request()->file('file'));
            return ResponseBuilder::success([]);
        } catch (\Throwable $e) {
            return ResponseBuilder::error(404);
        }
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Organisation $organisation)
    {
        return [
            'id' => $organisation->id,
            'name' => $organisation->name,
            'description' => $organisation->description,
            'country_id' => $organisation->country_id,
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/organisations",
     *   summary="Add Organisation",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Organisation object",
     *         @OA\JsonContent(ref="#/components/schemas/OrganisationRequest")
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
    public function store(Request $request)
    {
        $rules = [
            'name' => 'required|string',
            'description' => 'string',
            'country_id' => 'required|integer|exists:countries,id',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $organisation = Organisation::where([
            ['name', $request->name],
            ['country_id', $request->country_id]
        ])->first();

        if ($organisation) {
            return ResponseBuilder::asError(422)->withMessage('organisation_already_exist_in_this_country')->build();
        }
        $organisation = new Organisation($request->all());

        $organisation->save();

        return ResponseBuilder::success($this->toArray($organisation));
    }

    /**
     * @OA\Schema(
     *     schema="UpdateOrganisationRequest",
     *     type="object",
     *     title="update Organisation Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="description", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/backoffice/organisations/{id}",
     *   summary="Update Organisation",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="organisation id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update organisation object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateOrganisationRequest")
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
    public function update(Request $request, $id)
    {
        $organisation = Organisation::find($id);
        if (!$organisation) return ResponseBuilder::asError(404)->withMessage('Organisation not found')->build();

        $rules = [
            'name' => 'required|string'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return ResponseBuilder::error(422, [], $v->errors()->messages());

        $newOrganisation = Organisation::where('name', $request->name)->first();

        if ($newOrganisation && $newOrganisation->id != $organisation->id) {
            return ResponseBuilder::asError(422)->withMessage('row already exists')->build();
        }
        $organisation->name = $request->name;
        if ($request->exists('description')) $organisation->description = $request->description;
        $organisation->save();

        return ResponseBuilder::success($this->toArray($organisation));
    }
}
