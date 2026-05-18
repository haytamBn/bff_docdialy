<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Faq;
use App\Models\Central\FaqCategorie;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class FaqController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Website faq",
 *     description="API Endpoints of Authentification"
 * )
 */
class FaqController extends Controller
{
    /**
     *
     * @OA\Get(
     *   path="/api/weblogbsite/faq",
     *   summary="Get faq",
     *   description="list of faq",
     *   tags={"Website"},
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

        $list = Faq::where('lang', $lang)
            ->where([
                'type' => 'website',
                'faq_categorie_id' => $id,
                'isActive' => true
            ])
            ->first();

        $faqCategory = FaqCategorie::find($id);
        $data = array_merge($list ? $list->toArray() : [], ['category' => $faqCategory->toArray()]);

        return ResponseBuilder::success($data);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/weblogbsite/faq-categories",
     *   summary="get faq categories",
     *   tags={"Website"},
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
        $faqCategorie = FaqCategorie::all();
        return ResponseBuilder::success($faqCategorie->toArray());
    }
}