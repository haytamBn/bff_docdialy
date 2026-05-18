<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Faq;
use App\Models\Central\FaqCategorie;
use App\Models\Central\Feedback;
use App\Models\Central\FeedbackType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class FaqController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard');
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/faq-categories",
     *   summary="get faq categories",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getFaqCategories(): \Symfony\Component\HttpFoundation\Response
    {
        $faq_categories = FaqCategorie::query()
            ->get();
        return ResponseBuilder::success($faq_categories->toArray());
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/faq",
     *   summary="Get faq",
     *   description="list of faq",
     *   tags={"MOBILE"},
     *   @OA\Parameter(
     *         name="$id",
     *         in="path",
     *         required=true,
     *         description="id faq group"
     *     ),
     *     @OA\Parameter(
     *         name="lang",
     *         in="path",
     *         required=false,
     *         description="langage publie faq"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     * @param Request $request
     * @return Response
     * @property number $id
     */
    public function index(Request $request, $id): Response
    {
        $lang = $request->header('lang', "fr");

        $faqs = Faq::where('lang', $lang)
            ->where([
                'type' => 'app',
                'faq_categorie_id' => $id,
                'isActive' => true
            ])
            ->first();

        $faqCategory = FaqCategorie::find($id);
        $data = array_merge($faqs ? $faqs->toArray() : [], ['category' => $faqCategory->toArray()]);

        return ResponseBuilder::success($data);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/feedback-types",
     *   summary="get feedback types",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getFeedbackTypes(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $lang = $request->header('lang', "fr");

        $feedback_types = FeedbackType::query()
            ->get();
        $list_feedback_types = [];
        foreach ($feedback_types as $key => $feedback_type) {
            $list_feedback_types[$key] = $feedback_type->typeToArray($lang);
        }
        return ResponseBuilder::success($list_feedback_types);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/feedback",
     *   summary="post feedback",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function storeFeedback(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'feedback_type_id' => 'required|exists:feedback_types,id',
            'comment' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $user_id = auth('mobile-api')->id();

        $feedback = new Feedback();
        $feedback->central_patient_id = $user_id;
        $feedback->feedback_type_id = $request->feedback_type_id;
        $feedback->comment = $request->comment;
        $feedback->save();

        return ResponseBuilder::success($feedback->toArray());
    }
}
