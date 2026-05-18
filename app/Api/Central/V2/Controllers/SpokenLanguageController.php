<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\SpokenLanguage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class SpokenLanguageController extends Controller
{

    /**
     *
     *
     * @OA\Get(
     *   path="/api/backoffice/list-languages",
     *   summary="get list languages  requests",
     *   tags={"BACKOFFICE"},
     *      @OA\Parameter(
     *          name="keyword",
     *          in="query",
     *          required=false,
     *          description="search by keyword"
     *      ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function listLanguages(Request $request)
    {
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        
        // On suppose que la table 'languages' contient les colonnes 'id' et 'label'
        $languages = SpokenLanguage::orderBy($order_by, $order);
        
        if ($request->has('keyword')) {
            $languages = $languages->where(
                DB::raw("CONCAT(label)"),
                'ILIKE',
                '%' . $request->keyword . '%'
            );
        }
        
        // Récupération des données sans pagination
        $list = $languages->get()->toArray();
        
        
        return ResponseBuilder::asSuccess()->withData($list)->build();
    }    
}
