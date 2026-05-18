<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\SuperSpeciality;
use App\Profile;
use App\OtherPlace;
use App\Certification;
use App\Convention;
use App\Models\Central\SpokenLanguage;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
/**
 * @OA\Get(
 *     path="/api/backoffice/cabinets/{cabinet_id}/users/{user_id}/profile",
 *     summary="Get profiles inside a cabinet",
 *     tags={"PROFILE"},
 *     @OA\Parameter(
 *         name="cabinet_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the cabinet",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Parameter(
 *         name="user_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the user",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Profile fetched successfully"
 *     ),
 *     @OA\Response(
 *         response=404,
 *         description="Profile not found"
 *     )
 * )
 */
    public function index($id ,$user_id)
        {
            $cabinet = Cabinet::find($id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }

            $tenant = \Tenancy::find($cabinet->tenant_id);
            $user = $tenant->run(function () use ($user_id, $cabinet) {
                $profile = Profile::firstOrCreate(['user_id'=> $user_id]); 
            
                if (!$profile) {
                    return []; 
                }
                $user = $profile->user; 
                return [
                    'profile' => $profile->toArray()
                ];
            });
            return ResponseBuilder::success($user);
        }

/**
 * @OA\Put(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/",
 *   summary="Update profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(
 *         property="your_array_property",
 *         type="array",
 *         @OA\Items(type="integer")
 *       )
 *     ),
 *   ),
     *   @OA\Response(response=200, description=" updated successfully"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="not found")
     * )
 * )
 */

public function update(Request $request, $cabinet_id, $profile_id)
{
    $cabinet = Cabinet::find($cabinet_id);
    if (!$cabinet) {
        return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
    }

    $tenant = \Tenancy::find($cabinet->tenant_id);
    if (!$tenant) {
        return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
    }

    $result = $tenant->run(function () use ($request, $profile_id) {
        $profile = Profile::find($profile_id);
        if (!$profile) {
            return ['error' => 'profil_not_found', 'status' => 404];
        }

        $profile->update($request->all());
        $profile->save();

        return ['message' => 'profil_updated_successfully'];
    });

    if (isset($result['error'])) {
        return ResponseBuilder::asError($result['status'])->withMessage($result['error'])->build();
    }

    return ResponseBuilder::success($result);
}
/**
 * @OA\Get(
 *     path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/superspecialities",
 *     summary="Get superspecialities for a profile inside a cabinet",
 *     tags={"PROFILE"},
 *     @OA\Parameter(
 *         name="cabinet_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the cabinet",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Parameter(
 *         name="profile_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the profile",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Successful response",
 *         @OA\JsonContent(
 *             type="array",
 *             @OA\Items(type="string")
 *         )
 *     )
 * )
 */
    public function getSuperSpecialities($cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }

            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $data = $tenant->run(function () use ($profile_id) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ['error' => 'profil_not_found', 'status' => 404];
                }

                $superSpecialityIds = \DB::table('profiles_super_specialities')
                    ->where('profile_id', $profile_id)
                    ->pluck('super_speciality_id');

                $superSpecialities = SuperSpeciality::whereIn('id', $superSpecialityIds)
                    ->get(['id', 'name_fr as label']);

                return ['data' => $superSpecialities];
            });

            return ResponseBuilder::success($data);
        }
/**
 * @OA\Post(
 *     path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/superspecialities",
 *     summary="POST superspecialities for a profile inside a cabinet",
 *     tags={"PROFILE"},
 *     @OA\Parameter(
 *         name="cabinet_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the cabinet",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Parameter(
 *         name="profile_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the profile",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Successful response",
 *         @OA\JsonContent(
 *             type="array",
 *             @OA\Items(type="string")
 *         ),
 *     )
 * )
 */

    public function addSuperSpeciality(Request $request, $cabinet_id, $profile_id)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $result = $tenant->run(function () use ($tenant, $profile_id, $cabinet_id, $request) {
            $profile = Profile::find($profile_id);
            if (!$profile) {
                return ['status' => 404, 'error' => 'profil_not_found'];
            }

            if (!$request->has('item_id') || is_null($request->item_id)) {
                return ['status' => 400, 'error' => 'super_speciality_id_missing'];
            }

            $superSpecialityId = $request->item_id;

            if (!SuperSpeciality::find($superSpecialityId)) {
                return ['status' => 404, 'error' => 'super_speciality_not_found'];
            }

            $alreadyAssigned = DB::table('profiles_super_specialities')->where([
                ['profile_id', $profile_id],
                ['super_speciality_id', $superSpecialityId],
            ])->exists();

            if ($alreadyAssigned) {
                return ['status' => 400, 'error' => 'super_speciality_already_assigned'];
            }
            tenantCacheFlush('me', $tenant->id, $profile->user_id);
            $profile->Super_specialities()->attach($superSpecialityId);
            return ['status' => 200, 'message' => 'super_speciality_assigned_successfully'];
        });

        // Traitement du retour ici (en dehors du run)
        if (isset($result['error'])) {
            return response()->json(['error' => $result['error']], $result['status']);
        }

        return response()->json(['message' => $result['message']], $result['status']);
    }

        /**
 * @OA\Delete(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/conventions",
 *   summary="Delete conventions for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(property="other_place_ids", type="array", @OA\Items(type="integer"))
 *     )
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */
    public function deleteSuperSpecialities(Request $request, $cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }

            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $superSpecialityIds = $request->input('item_id', []);

            $data = $tenant->run(function () use ($tenant, $profile_id, $superSpecialityIds, $cabinet_id) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ResponseBuilder::asError(404)->withMessage('profil_not_found')->build();
                }

                if (!$superSpecialityIds) {
                    return ResponseBuilder::asError(404)->withMessage('request_not_found')->build();
                }
               tenantCacheFlush('me', $tenant->id, $profile->user_id);
                $profile->Super_specialities()->detach($superSpecialityIds);
                return ['message' => 'superSpeciality_deleted_successfully'];
            });

            return ResponseBuilder::success($data);
        }
/**
 * @OA\Get(
 *     path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/otherplaces",
 *     summary="Get otherplaces for a profile inside a cabinet",
 *     tags={"PROFILE"},
 *     @OA\Parameter(
 *         name="cabinet_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the cabinet",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Parameter(
 *         name="profile_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the profile",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Successful response",
 *         @OA\JsonContent(type="array", @OA\Items(type="string"))
 *     )
 * )
 */

    public function getOtherPlaces($cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }
        
            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }
        
            $data = $tenant->run(function () use ($profile_id) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ['error' => 'profil_not_found', 'status' => 404];
                }
        
                $otherPlaceIds = \DB::table('profiles_other_places')
                    ->where('profile_id', $profile_id)
                    ->pluck('other_place_id');
        
                $otherPlaces = OtherPlace::whereIn('id', $otherPlaceIds)
                    ->get(['id', 'label']);
        
                return ['data' => $otherPlaces];
            });
        
            return ResponseBuilder::success($data);
        }
/**
 * @OA\Post(
 *     path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/otherplaces",
 *     summary="Post otherplaces for a profile inside a cabinet",
 *     tags={"PROFILE"},
 *     @OA\Parameter(
 *         name="cabinet_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the cabinet",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Parameter(
 *         name="profile_id",
 *         in="path",
 *         required=true,
 *         description="The ID of the profile",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Successful response",
 *         @OA\JsonContent(type="array", @OA\Items(type="string"))
 *     )
 * )
 */

public function addOtherPlaces(Request $request, $cabinet_id, $profile_id)
{
    $cabinet = Cabinet::find($cabinet_id);
    if (!$cabinet) {
        return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
    }

    $tenant = \Tenancy::find($cabinet->tenant_id);
    if (!$tenant) {
        return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
    }

    $result = $tenant->run(function () use ($request, $profile_id) {
        $profile = Profile::find($profile_id);

        if (!$profile) {
            return ['error' => 'profil_not_found', 'status' => 404];
        }

        if ($request->has('label') && !is_null($request->label)) {
            $data = array('label' => $request->label);
            $other_place = OtherPlace::create($data);
            $profile->other_places()->attach($other_place->id);

            return ['message' => 'otherPlaces_added_successfully'];
        }


    });

    return ResponseBuilder::success($result);
}
/**
 * @OA\Put(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/otherplaces",
 *   summary="update otherplaces for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(property="other_place_ids", type="array", @OA\Items(type="integer"))
 *     )
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description=" not found")
* )
 */
public function updateOtherPlaces(Request $request, $cabinet_id, $profile_id, $other_place_id)
{
    $cabinet = Cabinet::find($cabinet_id);
    if (!$cabinet) {
        return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
    }

    $tenant = \Tenancy::find($cabinet->tenant_id);
    if (!$tenant) {
        return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
    }

    $result = $tenant->run(function () use ($request, $profile_id, $other_place_id) {
        $profile = Profile::find($profile_id);
        if (!$profile) {
            return ['error' => 'profil_not_found', 'status' => 404];
        }

        $other_place = OtherPlace::find($other_place_id);
        if (!$other_place) {
            return ['error' => 'other_place_not_found', 'status' => 404];
        }
        $other_place->update($request->all());
        $other_place->save();

        return ['message' => 'otherPlace_updated_successfully'];
    });

    if (isset($result['error'])) {
        return ResponseBuilder::asError($result['status'])->withMessage($result['error'])->build();
    }

    return ResponseBuilder::success($result);
}

/**
 * @OA\Delete(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/otherplaces",
 *   summary="Delete otherplaces for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(property="other_place_ids", type="array", @OA\Items(type="integer"))
 *     )
 *   ),
 *   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */
public function deleteOtherPlaces(Request $request, $cabinet_id, $profile_id)
{
    $cabinet = Cabinet::find($cabinet_id);
    if (!$cabinet) {
        return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
    }

    $tenant = \Tenancy::find($cabinet->tenant_id);
    if (!$tenant) {
        return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
    }

    $otherPlaceIds = $request->input('item_id', []);

    $data = $tenant->run(function () use ($profile_id, $otherPlaceIds) {
        $profile = Profile::find($profile_id);
        if (!$profile) {
            return ResponseBuilder::asError(404)->withMessage('profil_not_found')->build();
        }

        if (!$otherPlaceIds) {
            return ResponseBuilder::asError(404)->withMessage('request_not_found')->build();
        }
        $profile->other_places()->detach($otherPlaceIds);
        return ['message' => 'OtherPlaces deleted successfully'];
    });

    return ResponseBuilder::success($data);
}
/**
 * @OA\Get(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/certifications",
 *   summary="Get certifications for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the cabinet",
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the profile",
 *     @OA\Schema(type="integer")
 *   ),
*   @OA\Response(response=200, description="updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */

    public function getCertifications($cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }
        
            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }
        
            $data = $tenant->run(function () use ($profile_id) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ResponseBuilder::asError(404)->withMessage('profil_not_found')->build();
                }
        
                $certificationIds = \DB::table('profiles_certifications')
                    ->where('profile_id', $profile_id)
                    ->pluck('certification_id');
        
                $certifications = Certification::whereIn('id', $certificationIds)
                    ->get(['id', 'label', 'year']);
        
                return ['data' => $certifications];
            });
        
            return ResponseBuilder::success($data);
        }
/**
 * @OA\Post(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/certifications",
 *   summary="Add certifications to a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(property="other_place_ids", type="array", @OA\Items(type="integer"))
 *     )
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description=" not found")
* )
 */
    public function addCertification(Request $request, $cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }

            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $result = $tenant->run(function () use ($request, $profile_id) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ['error' => 'profil_not_found', 'status' => 404];
                }

                if ($request->has('label') && !is_null($request->label)) {
                    $certification = Certification::create([
                        'label' => $request->label,
                        'year' => $request->year
                    ]);

                    $profile->certifications()->attach($certification->id);

                    return ['message' => 'certification_added_successfully'];
                }

                return ['error' => 'label_required', 'status' => 400];
            });

            if (isset($result['error'])) {
                return ResponseBuilder::asError($result['status'])->withMessage($result['error'])->build();
            }

            return ResponseBuilder::success($result);
        }
        /**
 * @OA\Put(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/certifications",
 *   summary="update certifications for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(property="certification_ids", type="array", @OA\Items(type="integer"))
 *     )
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description=" not found")
* )
 */
public function updateCertification(Request $request, $cabinet_id, $profile_id, $certification_id)
{
    $cabinet = Cabinet::find($cabinet_id);
    if (!$cabinet) {
        return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
    }

    $tenant = \Tenancy::find($cabinet->tenant_id);
    if (!$tenant) {
        return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
    }

    $result = $tenant->run(function () use ($request, $profile_id, $certification_id) {
        $profile = Profile::find($profile_id);
        if (!$profile) {
            return ['error' => 'profil_not_found', 'status' => 404];
        }

        $certification = Certification::find($certification_id);
        if (!$certification) {
            return ['error' => 'other_place_not_found', 'status' => 404];
        }

        if (!$profile->certifications->contains($certification_id)) {
            return ['error' => 'relation_not_found', 'status' => 404];
        }

        $label = $request->input('label');
        $year = $request->input('year');
        if (!$label) {
            return ['error' => 'label_required', 'status' => 400];
        }

        $certification->label = $label;
        $certification->year = $year;
        $certification->save();

        return ['message' => 'otherPlace_updated_successfully'];
    });

    if (isset($result['error'])) {
        return ResponseBuilder::asError($result['status'])->withMessage($result['error'])->build();
    }

    return ResponseBuilder::success($result);
}
/**
 * @OA\Delete(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/certifications",
 *   summary="Delete certifications for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(
*      property="delete", 
*      type="array", 
*      @OA\Items(type="integer")
*     )
*     )
*   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */
    public function deleteCertification(Request $request, $cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }

            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $certificatonIds = $request->input('item_id', []);

            $data = $tenant->run(function () use ($profile_id, $certificatonIds) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ['error' => 'profil_not_found', 'status' => 404];
                }

                if (!$certificatonIds) {
                    return ['error' => 'request_not_found', 'status' => 404];
                }

                $profile->certifications()->detach($certificatonIds);
                return ['message' => 'certifications_deleted_successfully'];
            });

            return ResponseBuilder::success($data);
        }
    /**
     * Transform the resource into an array.
     *
     * @param Convention $convention
     * @return array
     */
    public function conventionToArray(Convention $convention)
    {
        return [
            'id' => $convention->id,
            'label' => $convention->label,
        ];
    }

/**
 * @OA\Get(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/conventions",
 *   summary="Get conventions for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the cabinet",
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the profile",
 *     @OA\Schema(type="integer")
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */
        
    public function getConventions(Request $request, $cabinet_id, $profile_id): Response
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }
        
            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }
        
            $data = $tenant->run(function () use ($request, $profile_id) {
                $profile = Profile::find($profile_id);
                if ($request->has('keyword')) {
                    $conventions = Convention::where('label', 'ilike', '%' . $request->keyword . '%')
                        ->get();
                } else {
                    $conventions = $profile->conventions;
                }
                $data = [];
                $data['data'] = [];
                if ($conventions) {
                    foreach ($conventions as $convention) {
                        $data['data'][] = $this->conventionToArray($convention);
                    }
                }
                return array_merge($data, ['total' => count($conventions)]);
            });
        
            return ResponseBuilder::success($data);
        }
/**
 * @OA\Post(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/conventions",
 *   summary="Post conventions for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the cabinet",
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the profile",
 *     @OA\Schema(type="integer")
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */

    public function addConvention(Request $request, $cabinet_id, $profile_id)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $result = $tenant->run(function () use ($request, $profile_id) {
            $profile = Profile::find($profile_id);
            if (!$profile) {
                return ['error' => 'profil_not_found', 'status' => 404];
            }

            if ($request->has('label') && !is_null($request->label)) {
                $convention = Convention::create([
                    'label' => $request->label,
                ]);

                $profile->conventions()->attach($convention->id);

                return ['message' => 'convention_added_successfully'];
            }

            return ['error' => 'label_required', 'status' => 400];
        });

        if (isset($result['error'])) {
            return ResponseBuilder::asError($result['status'])->withMessage($result['error'])->build();
        }

        return ResponseBuilder::success($result);
    }
/**
 * @OA\Delete(
 *   path="/api/tenant/cabinets/{cabinet_id}/profiles/{profile_id}/conventions",
 *   summary="Delete conventions for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(
 *         property="convention_ids",
 *         type="array",
 *         @OA\Items(type="integer")
 *       )
 *     )
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */

    public function deleteConvention(Request $request, $cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }

            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $conventionIds = $request->input('item_id', []);

            $data = $tenant->run(function () use ($profile_id, $conventionIds) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ['error' => 'profil_not_found', 'status' => 404];
                }

                if (!$conventionIds) {
                    return ResponseBuilder::asError(404)->withMessage('request_not_found')->build();
                }
                $profile->Conventions()->detach($conventionIds);
                return ['message' => 'convention_deleted_successfully'];
            });

            return ResponseBuilder::success($data);
        }
/**
 *
 * @OA\Get(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/languages",
 *   summary="list languages for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the cabinet",
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the profile",
 *     @OA\Schema(type="integer")
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */
    public function listProfileLanguages(Request $request, $profile_id): Response
        {
            $profile = Profile::find($profile_id);
            if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
            if ($request->has('keyword')) {
                $languages = SpokenLanguage::where('label', 'ilike', '%' . $request->keyword . '%')
                    ->get();
            } else {
                $languagesID = DB::table('profiles_languages')->where('profile_id', $id)->pluck('language_id');
                $languages = SpokenLanguage::whereIn('id', $languagesID)->get();
    
            }
            $data = [];
            $data['data'] = [];
            if ($languages) {
                foreach ($languages as $language) {
                    $data['data'][] = $this->languageToArray($language);
                }
            }
            $data = array_merge($data, ['total' => count($languages)]);
            return ResponseBuilder::asSuccess()->withData($data)->build();
        }


    public function getLanguages($cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }

            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $data = $tenant->run(function () use ($profile_id) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ['error' => 'profil_not_found', 'status' => 404];
                }

                $languageIds = \DB::table('profiles_languages')
                    ->where('profile_id', $profile_id)
                    ->pluck('language_id');

                $languages = SpokenLanguage::whereIn('id', $languageIds)
                    ->get(['id', 'label']);

                return ['data' => $languages];
            });

            return ResponseBuilder::success($data);
        }

              /**
 * @OA\Delete(
 *   path="/api/tenant/cabinets/{cabinet_id}/profiles/{profile_id}/languages",
 *   summary="Delete languages for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *        *       @OA\Property(
*      property="delete", 
*      type="array", 
*      @OA\Items(type="integer")
*     )
 *     )
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */
    public function deleteLanguage(Request $request, $cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }

            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }

            $data = $tenant->run(function () use ($request, $profile_id) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ['error' => 'profil_not_found', 'status' => 404];
                }

                if ($request->has('item_id') && !is_null($request->item_id)) {
                    $profile->languages()->detach($request->item_id);
                    return ['message' => 'language_deleted_successfully'];

                }
                return ['message' => 'language_deleted_successfully'];
            });

            return ResponseBuilder::success($data);
        }  
        
/**
 *
 * @OA\Post(
 *   path="/api/tenant/cabinets/{cabinet_id}/profiles/{profile_id}/languages",
 *   summary="Post languages for a profile inside a cabinet",
 *   tags={"PROFILE"},
 *   @OA\Parameter(
 *     name="cabinet_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the cabinet",
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Parameter(
 *     name="profile_id",
 *     in="path",
 *     required=true,
 *     description="The ID of the profile",
 *     @OA\Schema(type="integer")
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description="not found")
* )
 */
  
    public function addLanguage(Request $request, $cabinet_id, $profile_id)
        {
            $cabinet = Cabinet::find($cabinet_id);
            if (!$cabinet) {
                return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
            }
        
            $tenant = \Tenancy::find($cabinet->tenant_id);
            if (!$tenant) {
                return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
            }
        
            $data = $tenant->run(function () use ($profile_id, $request) {
                $profile = Profile::find($profile_id);
                if (!$profile) {
                    return ['error' => 'profil_not_found', 'status' => 404];
                }
        
                if ($request->has('item_id') && !is_null($request->item_id)) {
                    $isLanguageAlreadyAssigned = DB::table('profiles_languages')->where([
                        ["profile_id", $profile_id],
                        ["language_id", $request->item_id]
                    ])->exists();
        
                    if ($isLanguageAlreadyAssigned) {
                        return ['error' => 'language_already_assigned', 'status' => 400];
                    }
        
                    $profile->languages()->attach($request->item_id);
                    return ['success' => 'language_assigned_successfully', 'status' => 200];
                }
        
                if ($request->has('label') && !is_null($request->label)) {
                    $language = SpokenLanguage::create(['label' => $request->label]);
                    $profile->languages()->attach($language->id);
                    return ['success' => 'language_created_and_assigned', 'status' => 200];
                }
        
                return ['error' => 'language_not_found', 'status' => 404];
            });
        
            return ResponseBuilder::success($data);
        }
        
}
