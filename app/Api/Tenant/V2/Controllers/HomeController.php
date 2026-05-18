<?php


namespace App\Api\Tenant\V2\Controllers;


use App\Http\Controllers\Controller;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;


class HomeController extends Controller
{


    /**
     * Show home page
     *
     * Get a JSON representation of home.
     *
     * @OA\Get(
     *   path="/api/tenant/home",
     *   summary="Home",
     *   @OA\Response(response=200, description="successful operation")
     * )
     */
    public function index(){

        $data=[
            'tenant'=> tenant('id')
        ];
        return ResponseBuilder::success($data);
    }
}
