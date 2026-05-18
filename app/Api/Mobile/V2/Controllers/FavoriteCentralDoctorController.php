<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralDoctor;
use App\Models\Central\FavoriteCentralDoctor;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class FavoriteCentralDoctorController extends Controller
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

    public function toggleFavoriteCentralDoctor($central_doctor_id): \Symfony\Component\HttpFoundation\Response
    {
        $user = auth('mobile-api')->user();
        $central_doctor = CentralDoctor::find($central_doctor_id);
        if (!$central_doctor) {
            return ResponseBuilder::asError(404)->withMessage('central_doctor_not_found')->build();
        }

        if ($user->favoriteCentralDoctors()->where('central_doctor_id', $central_doctor_id)->exists()) {
            $user->favoriteCentralDoctors()->detach($central_doctor_id);
            return ResponseBuilder::success(['message' => 'central_doctor_removed_from_favorites']);
        }

        $user->favoriteCentralDoctors()->attach($central_doctor_id);
        return ResponseBuilder::success(['message' => 'central_doctor_added_to_favorites']);
    }

    public function listFavoriteCentralDoctors(Request $request): \Illuminate\Http\JsonResponse
    {
        $offset = $request->query('offset', 4);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $user_id = auth('mobile-api')->id();

        $favorite_central_doctors = FavoriteCentralDoctor::with('doctor')
            ->whereHas('doctor')
            ->where('central_patient_id', $user_id)
            ->orderBy($order_by, $order);
        $list_favorite_central_doctors = [];
        $favorite_central_doctors = $favorite_central_doctors->paginate($offset, ['*'], 'page', $page);
        foreach ($favorite_central_doctors as $key => $favorite_central_doctor) {
            $list_favorite_central_doctors[$key] = $favorite_central_doctor->mobileToArray($lang);
        }
        return response()->json($list_favorite_central_doctors);
    }
}
