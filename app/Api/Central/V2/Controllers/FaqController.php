<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Faq;
use App\Models\Central\FaqCategorie;
use App\Models\Central\FaqQuestionResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class FaqController extends Controller
{
    /**
     * Create a new FaqController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:faq-list', ['only' => ['index', 'show']]);
        $this->middleware('permission:faq-create', ['only' => ['store']]);
        $this->middleware('permission:faq-edit', ['only' => ['update']]);
        $this->middleware('permission:faq-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/faq",
     *   tags={"BACKOFFICE"},
     *   summary="Get all faqs",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function  index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $faqs = Faq::orderBy($order_by, $order);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $faqs = $faqs->where(
                DB::raw("CONCAT(question, ' ', response)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('type') && $request->filled('type')) {
            $faqs = $faqs->where(
                'type',
                'ILIKE',
                "%" . $request->type . "%"
            );
        }

        if ($request->has('lang') && $request->filled('lang')) {
            $faqs = $faqs->where('lang', $request->lang);
        }

        if ($request->has('categorie') && $request->filled('categorie')) {
            $faqs = $faqs->where('faq_categorie_id', $request->categorie);
        }

        $faqs = $faqs->paginate($offset, ['*'], 'page', $page);
        $data = array_merge($faqs->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/faq",
     *   summary="Add faq",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Faq object",
     *         @OA\JsonContent(ref="#/components/schemas/FaqRequest")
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
            'type' => 'required|in:captin,erp,website,app',
            'faq_categorie_id' => 'required|integer|exists:faq_categories,id',
            'faq' => 'required|array|min:1',
        ];
        $v = Validator::make($request->all(), $rules);

        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $storeFaq = Faq::create([
            'lang' => $request->lang,
            'type' => $request->type,
            'faq_categorie_id' => $request->faq_categorie_id,
        ]);

        foreach($request->faq as $key => $faq) {
            $storeFaq->faqsQuestionsResponses()->create([
                'question' => $faq['question'],
                'response' => $faq['response'],
                'order' => $key,
            ]);
        }

        return ResponseBuilder::success($storeFaq);
    }

    /**
     * Show Details faq
     *
     */
    public function show($id)
    {
        $faq = Faq::find($id);
        if (!$faq) {
            return ResponseBuilder::asError(404)->withMessage('faq_not_found')->build();
        }

        return ResponseBuilder::success($faq->toArray());
    }

    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/faq/{id}",
     *   summary="Update faq",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="faq id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Faq object",
     *         @OA\JsonContent(ref="#/components/schemas/FaqRequest")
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
            'type' => 'required|in:captin,erp,website,app',
            'faq_categorie_id' => 'required|integer|exists:faq_categories,id',
            'faq' => 'required|array|min:1',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $updateFaq = Faq::find($id);
        if (!$updateFaq) return ResponseBuilder::asError(404)->withMessage('faq_not_found')->build();


        $updateFaq->update([
            'faq_categorie_id' => $request->faq_categorie_id,
        ]);

        foreach($request->faq as $key => $faq) {
            if(array_key_exists('id', $faq)) {
                $updateFaq->faqsQuestionsResponses()->where('id', $faq['id'])->update([
                    'question' => $faq['question'],
                    'response' => $faq['response'],
                    'order' => $key,
                ]);
            } else {
                $updateFaq->faqsQuestionsResponses()->create([
                    'question' => $faq['question'],
                    'response' => $faq['response'],
                    'order' => $key,
                ]);
            }
        }

        return ResponseBuilder::success($updateFaq);
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/faq/{id}",
     *   summary="Delete faq",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="faq id"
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
        $faq = Faq::find($id);
        if (!$faq) return ResponseBuilder::asError(404)->withMessage('faq_not_found')->build();
        $faq->faqsQuestionsResponses()->delete();
        $faq->delete();
        return ResponseBuilder::success();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/faq/question-response/{id}",
     *   summary="Delete faq question response",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="faq question response by id"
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
    public function destroyQuestionResponse(Request $request, $id)
    {
        $delete = FaqQuestionResponse::find($id);

        if (!$delete) return ResponseBuilder::asError(404)->withMessage('faq_not_found')->build();

        $delete->delete();
        return ResponseBuilder::success();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/faq-categories",
     *   summary="get faq categories",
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
    public function getFaqCategories()
    {
        $faqCategorie = FaqCategorie::get();
        return ResponseBuilder::success($faqCategorie->toArray());
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/faq-types",
     *   summary="get faq types",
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
    public function getFaqTypes()
    {
        return ResponseBuilder::success(['captin', 'erp', 'website', 'app']);
    }


    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/faq/active/{id}",
     *   summary="active or desctive faq",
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
    public function changeStatusFaq(Request $request, $id)
    {
        $rules = [
            'active' => 'required|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $find = Faq::find($id);
        if (!$find) return ResponseBuilder::asError(404)->withMessage('faq_not_found')->build();

        // disable others faq in same type and category where $request->active is true
        if($request->active) {
            Faq::where([
                "type" => $find->type,
                "faq_categorie_id" => $find->faq_categorie_id,
                "lang" => $find->lang,
            ])->update(["isActive" => false]);
        }

        $find->update(["isActive" => $request->active]);
        return ResponseBuilder::success();
    }
}