<?php

namespace app\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Onboarding;
use App\Models\Central\OnboardingGroup;
use App\Services\OnboardingDocuments\Create as CreateDocument;
use App\Services\OnboardingDocuments\Destroy as DestroyDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class OnboardingController extends Controller
{
    /**
     * Create a new OnboardingController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:onboarding-list', ['only' => ['index', 'show']]);
        $this->middleware('permission:onboarding-create', ['only' => ['store']]);
        $this->middleware('permission:onboarding-edit', ['only' => ['update']]);
        $this->middleware('permission:onboarding-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/onboarding",
     *   tags={"BACKOFFICE"},
     *   summary="Get all onboarding",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $onboardings = OnboardingGroup::orderBy($order_by, $order);

        if ($request->has('lang') && $request->filled('lang')) {
            $onboardings = $onboardings->where('lang', $request->lang);
        }

        $onboardings = $onboardings->paginate($offset, ['*'], 'page', $page);
        $data = array_merge($onboardings->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/onboarding",
     *   summary="Add onboarding",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Onboarding Group object",
     *         @OA\JsonContent(ref="#/components/schemas/OnboardingGroupRequest")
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
            'lang' => 'required|string',
            'title' => 'required|string',
            'onboarding' => 'required|array|min:1',
            'onboarding.*.title' => 'required|string',
            'onboarding.*.description' => 'required|string',
            'onboarding.*.file' => 'required|mimes:svg',
            'onboarding.*.file_name' => 'required|string',
            'onboarding.*.size' => 'required|numeric|max:10485760',
        ];
        $v = Validator::make($request->all(), $rules);

        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $storeOnboardingGroup = OnboardingGroup::create([
            'lang' => $request->lang,
            'title' => $request->title
        ]);

        foreach ($request->onboarding as $key => $item) {
            $storeOnboarding = $storeOnboardingGroup->onboarding()->create([
                'title' => $item['title'],
                'description' => $item['description'],
                'order' => $key,
            ]);
            $document_creator = new CreateDocument($request, $item, $storeOnboarding->id);
            $document_creator->execute();
        }

        return ResponseBuilder::success($storeOnboardingGroup);
    }

    /**
     * Show Details Onboarding
     *
     */
    public function show($id)
    {
        $onboarding = OnboardingGroup::find($id);
        if (!$onboarding) {
            return ResponseBuilder::asError(404)->withMessage('onboarding_not_found')->build();
        }

        return ResponseBuilder::success($onboarding->toArray());
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/onboarding/{id}",
     *   summary="Delete onboarding",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="onboarding id"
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
    public function destroy(Request $request, $id)
    {
        $deleteOnboardingGroup = OnboardingGroup::find($id);
        if (!$deleteOnboardingGroup) return ResponseBuilder::asError(404)->withMessage('onboarding_not_found')->build();

        foreach ($deleteOnboardingGroup->onboarding as $onboarding) {
            $file = $onboarding->documents()->first();
            if ($file) {
                $document_destroyer = new DestroyDocument($file, $request);
                $document_destroyer->execute();
            }
        }

        $deleteOnboardingGroup->onboarding()->delete();
        $deleteOnboardingGroup->delete();
        return ResponseBuilder::success();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/onboarding-screen/{id}",
     *   summary="Delete onboarding screen",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="onboarding screen by id"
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
    public function destroyScreen(Request $request, $id)
    {
        $deleteOnboarding = Onboarding::find($id);

        if (!$deleteOnboarding) return ResponseBuilder::asError(404)->withMessage('Onboarding_not_found')->build();
        $file = $deleteOnboarding->documents()->first();
        if ($file) {
            $document_destroyer = new DestroyDocument($file, $request);
            $document_destroyer->execute();
        }
        $deleteOnboarding->delete();
        return ResponseBuilder::success();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/onboarding/active/{id}",
     *   summary="active or desctive onboarding",
     *   tags={"BACKOFFICE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function changeStatusOnboarding(Request $request, $id)
    {
        $rules = [
            'status' => 'required|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $onboardingGroup = OnboardingGroup::find($id);
        if (!$onboardingGroup) return ResponseBuilder::asError(404)->withMessage('onboarding_not_found')->build();

        // disable others Onboarding in same type and lang where $request->status is true
        if ($request->status) {
            OnboardingGroup::where([
                "lang" => $onboardingGroup->lang,
            ])->update(["status" => false]);
        }

        $onboardingGroup->update(["status" => $request->status]);
        return ResponseBuilder::success($onboardingGroup);
    }

    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/onboarding/{id}",
     *   summary="Update onboarding",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="onboarding id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="onboarding object",
     *         @OA\JsonContent(ref="#/components/schemas/OnboardingRequest")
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
        $rules = [
            'lang' => 'required|string',
            'title' => 'required|string',
            'onboarding' => 'required|array|min:1',
            'onboarding.*.title' => 'required|string',
            'onboarding.*.description' => 'required|string',
            'onboarding.*.file' => 'mimes:svg',
            'onboarding.*.file_name' => 'string',
            'onboarding.*.size' => 'numeric|max:10485760',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $updateOnboardingGroup = OnboardingGroup::find($id);
        if (!$updateOnboardingGroup) return ResponseBuilder::asError(404)->withMessage('Onboarding_not_found')->build();
        $updateOnboardingGroup->update([
            'title' => $request->title
        ]);

        foreach ($request->onboarding as $key => $item) {
            if (array_key_exists('id', $item)) {
                $updateOnboardingGroup->onboarding()->where('id', $item['id'])->update([
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'order' => $key,
                ]);
                if ($request->hasFile("onboarding.$key.file")) {
                    $file = $updateOnboardingGroup->onboarding()->where('id', $item['id'])->first()->documents()->first();
                    if ($file) {
                        $document_destroyer = new DestroyDocument($file, $request);
                        $document_destroyer->execute();
                    }
                    $document_creator = new CreateDocument($request, $item, $item['id']);
                    $document_creator->execute();
                }
            } else {
                $storeOnboarding = $updateOnboardingGroup->onboarding()->create([
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'order' => $key,
                ]);
                $document_creator = new CreateDocument($request, $item, $storeOnboarding->id);
                $document_creator->execute();
            }
        }

        return ResponseBuilder::success($updateOnboardingGroup->toArray());
    }
}