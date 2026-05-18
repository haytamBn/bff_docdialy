<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Certification;
use App\Convention;
use App\Http\Controllers\Controller;
use App\Language;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralDoctor;
use App\Models\Central\SpokenLanguage;
use App\Models\Central\SuperSpeciality;
use App\OtherPlace;
use App\Profile;
use App\ProfileSuperSpeciality;
use App\SuperSpecialities;
use App\UserSpecialities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     */
    public function __construct()
    {

    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/profile",
     *   summary="Get profile",
     *   tags={"PROFILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index()
    {
        $user_id = Auth::id();
        $profile = Profile::firstOrCreate(['user_id' => $user_id]);
        $data = ['profile' => $this->toArray($profile)];
        return ResponseBuilder::success($data);
    }

    /**
     * Transform the resource into an array.
     *
     * @param Profile $profile
     * @return array
     */
    public function toArray(Profile $profile): array
    {
        return [
            'id' => $profile->id,
            'presentation' => $profile->presentation,
            'first_practice_year' => $profile->first_practice_year,
            'facebook' => $profile->facebook,
            'instagram' => $profile->instagram,
            'youtube' => $profile->youtube,
            'linkedin' => $profile->linkedin,
        ];
    }

    /**
     *
     * @OA\Schema(
     *     schema="ProfileRequest",
     *     type="object",
     *     title="Profile Request",
     *     properties={
     *         @OA\Property(property="presentation", type="string"),
     *         @OA\Property(property="first_practice_year", type="integer"),
     *         @OA\Property(property="facebook", type="string"),
     *         @OA\Property(property="instagram", type="string"),
     *         @OA\Property(property="youtube", type="string"),
     *         @OA\Property(property="linkedin", type="string"),
     *     }
     * )
     * @OA\Post(
     *   path="/api/tenant/profile",
     *   summary="Add profile info",
     *   tags={"PROFILE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="profile object",
     *         @OA\JsonContent(ref="#/components/schemas/ProfileRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     */
    public function store(Request $request): Response
    {
        $rules = [
            'presentation' => 'string|nullable',
            'first_practice_year' => 'numeric|nullable',
            'facebook' => 'string|nullable',
            'instagram' => 'string|nullable',
            'youtube' => 'string|nullable',
            'linkedin' => 'string|nullable',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user_uuid = Auth::id();
        $profile = Profile::firstWhere('user_id', $user_uuid);
        if ($profile) return ResponseBuilder::asError(404)->withMessage('profile_already_exists')->build();

        $data = array_merge($request->all(), ['user_id' => $user_uuid]);
        $profile = new Profile($data);
        $profile->save();

        return ResponseBuilder::success($this->toArray($profile));
    }

    /**
     *
     * * @OA\Schema(
     *     schema="ArabicProfileRequest",
     *     type="object",
     *     title="Arabic Profile Request",
     *     properties={
     *         @OA\Property(property="presentation_ar", type="string"),
     *         @OA\Property(property="first_name_ar", type="string"),
     *         @OA\Property(property="last_name_ar", type="string"),
     *         @OA\Property(property="address_ar", type="string"),
     *     }
     * )
     * @OA\Put(
     *   path="/api/tenant/profile_ar",
     *   summary="Update Arabic fields Profile",
     *  @OA\RequestBody(
     *         required=true,
     *         description="Profile object",
     *         @OA\JsonContent(ref="#/components/schemas/ArabicProfileRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     */
    public function updateArabicProfile(Request $request): Response
    {
        $user = Auth::user();
        if (!$user) return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();

        $rules = [
            'presentation_ar' => 'string|nullable',
            'first_name_ar' => 'string',
            'last_name_ar' => 'string',
            'address_ar' => 'string|nullable',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $profile = Profile::firstOrCreate(['user_id' => $user->id]);
        $user->first_name_ar = $request->first_name_ar;
        $user->last_name_ar = $request->last_name_ar;
        $user->address_ar = $request->address_ar;
        if ($user->save()) {
            $tenantId = tenant('id');
            $central_doctor = CentralDoctor::where([['tenant_doctor_id', $user->id], ['tenant_id', $tenantId]])->first();
            if ($central_doctor) {
                $data = [
                    "name_ar" => $user->first_name_ar . " " . $user->last_name_ar,
                    "address" => $user->address_ar != "" ? $user->address_ar : $central_doctor->address_ar,
                ];
                $central_doctor->update($data);
            }
            $profile->presentation_ar = $request->presentation_ar;
            $profile->save();
        }

        return ResponseBuilder::asSuccess(200)->withMessage('profile_updated_successfully')->build();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/profile/{profile_id}",
     *   summary="Update Profile",
     *     @OA\Parameter(
     *         name="profile_id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Profile object",
     *         @OA\JsonContent(ref="#/components/schemas/ProfileRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $profile_id
     * @param Request $request
     * @return Response
     */
    public function update($profile_id, Request $request): Response
    {
        $rules = [
            'presentation' => 'string|nullable',
            'first_practice_year' => 'numeric|nullable',
            'facebook' => 'string|nullable',
            'instagram' => 'string|nullable',
            'youtube' => 'string|nullable',
            'linkedin' => 'string|nullable',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $profile = Profile::find($profile_id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();

        $profile->update($request->all());
        $profile->save();
        return ResponseBuilder::asSuccess(200)->withMessage('profile_updated_successfully')->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/profile_ar",
     *   summary="Update Arabic fields Profile",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     */
    public function getArabicProfile(Request $request): Response
    {
        $user = Auth::user();
        if (!$user) return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();

        $profile = Profile::firstOrCreate(['user_id' => $user->id]);
        $data = [
            'first_name_ar' => $user->first_name_ar,
            'last_name_ar' => $user->last_name_ar,
            'address_ar' => $user->address_ar,
            'presentation_ar' => $profile ? $profile->presentation_ar : null,
        ];
        return ResponseBuilder::success($data);
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/profile/certifications/{id}",
     *     summary="Get List of certification",
     *     tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function listProfileCertifications(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
        if ($request->has('keyword')) {
            $certifications = Certification::where('label', 'ilike', '%' . $request->keyword . '%')
                ->get();
        } else {
            $certifications = $profile->certifications;
        }
        $data = [];
        $data['data'] = [];
        if ($certifications) {
            foreach ($certifications as $certification) {
                $data['data'][] = $this->certificationToArray($certification);
            }
        }
        $data = array_merge($data, ['total' => count($certifications)]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param Certification $certification
     * @return array
     */
    public function certificationToArray(Certification $certification)
    {
        return [
            'id' => $certification->id,
            'label' => $certification->label,
            'year' => $certification->year,
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenent/profile/certifications/{id}",
     *   summary="add and assign certification",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="certifications object",
     *         @OA\Parameter(name="id"),
     *         @OA\Parameter(name="label"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function addAndAssignCertification(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();

        if ($request->has('item_id') && !is_null($request->item_id)) {
            $isCertificationAlreadyAssigned = DB::table('profiles_certifications')->where([
                ["profile_id", $id],
                ["certification_id", $request->item_id]
            ])->exists();

            if ($isCertificationAlreadyAssigned) {
                return ResponseBuilder::asError(400)->withMessage('certification_already_assigned')->build();
            }
            $profile->certifications()->attach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('certification_assigned_successfully')->build();
        }

        if ($request->has('label') && !is_null($request->label)) {
            $data = array('label' => $request->label);
            if ($request->has('year') && !is_null($request->year)) {
                $data = array_merge($data, ['year' => $request->year]);
            }
            $certification = Certification::create($data);
            $profile->certifications()->attach($certification->id);
            return ResponseBuilder::asSuccess()->withData(["message" => 'certification_assigned_successfully', "id" => $certification->id])->build();
        }
        return ResponseBuilder::asError(404)->withMessage('certification_not_found')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenent/profile/certifications/{id}",
     *   summary="detach certification",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="certification object",
     *         @OA\Parameter(name="certification_id"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function deselectCertification(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
        if ($request->has('item_id') && !is_null($request->item_id)) {
            $profile->certifications()->detach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('certification_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(404)->withMessage('certification_deletion_failed')->build();
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/profile/otherplaces/{id}",
     *     summary="Get List of other places",
     *     tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function listProfileOtherPlaces(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
        if ($request->has('keyword')) {
            $otherplaces = OtherPlace::where('label', 'ilike', '%' . $request->keyword . '%')
                ->get();
        } else {
            $otherplaces = $profile->other_places;
        }
        $data = [];
        $data['data'] = [];
        if ($otherplaces) {
            foreach ($otherplaces as $otherplace) {
                $data['data'][] = $this->otherPlaceToArray($otherplace);
            }
        }
        $data = array_merge($data, ['total' => count($otherplaces)]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param OtherPlace $otherPlace
     * @return array
     */
    public function otherPlaceToArray(OtherPlace $otherPlace)
    {
        return [
            'id' => $otherPlace->id,
            'label' => $otherPlace->label,
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenent/profile/otherplaces/{id}",
     *   summary="add and assign otherplaces",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="other places object",
     *         @OA\Parameter(name="other_place_id"),
     *         @OA\Parameter(name="label"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function addAndAssignOtherPlace(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();

        if ($request->has('item_id') && !is_null($request->item_id)) {
            $isOtherPlaceAlreadyAssigned = DB::table('profiles_other_places')->where([
                ["profile_id", $id],
                ["other_place_id", $request->item_id]
            ])->exists();

            if ($isOtherPlaceAlreadyAssigned) {
                return ResponseBuilder::asError(400)->withMessage('other_place_already_assigned')->build();
            }
            $profile->other_places()->attach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('other_place_assigned_successfully')->build();
        }

        if ($request->has('label') && !is_null($request->label)) {
            $data = array('label' => $request->label);
            $other_place = OtherPlace::create($data);
            $profile->other_places()->attach($other_place->id);
            return ResponseBuilder::asSuccess()->withData(["message" => 'other_place_assigned_successfully', "id" => $other_place->id])->build();
        }
        return ResponseBuilder::asError(404)->withMessage('other_place_not_found')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenent/profile/otherplaces/{id}",
     *   summary="detach other places",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="otherplaces object",
     *         @OA\Parameter(name="other_place_id"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function deselectOtherPlace(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
        if ($request->has('item_id') && !is_null($request->item_id)) {
            $profile->other_places()->detach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('other_place_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(404)->withMessage('other_place_deletion_failed')->build();
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/profile/conventions/{id}",
     *     summary="Get List of conventions",
     *     tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function listProfileConventions(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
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
        $data = array_merge($data, ['total' => count($conventions)]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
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
     *
     * @OA\Post(
     *   path="/api/tenent/profile/conventions/{id}",
     *   summary="add and assign conventions",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="convention object",
     *         @OA\Parameter(name="convention_id"),
     *         @OA\Parameter(name="label"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function addAndAssignConvention(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();

        if ($request->has('item_id') && !is_null($request->item_id)) {
            $isConventionAlreadyAssigned = DB::table('profiles_conventions')->where([
                ["profile_id", $id],
                ["convention_id", $request->item_id]
            ])->exists();

            if ($isConventionAlreadyAssigned) {
                return ResponseBuilder::asError(400)->withMessage('convention_already_assigned')->build();
            }
            $profile->conventions()->attach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('convention_assigned_successfully')->build();
        }

        if ($request->has('label') && !is_null($request->label)) {
            $data = array('label' => $request->label);
            $convention = Convention::create($data);
            $profile->conventions()->attach($convention->id);
            return ResponseBuilder::asSuccess()->withData(["message" => 'convention_assigned_successfully', "id" => $convention->id])->build();
        }
        return ResponseBuilder::asError(404)->withMessage('convention_not_found')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenent/profile/conventions/{id}",
     *   summary="detach convention",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="conventions object",
     *         @OA\Parameter(name="convention_id"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function deselectConvention(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
        if ($request->has('item_id') && !is_null($request->item_id)) {
            $profile->conventions()->detach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('convention_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(404)->withMessage('convention_deletion_failed')->build();
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/profile/languages/{id}",
     *     summary="Get List of languages",
     *     tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function listProfileLanguages(Request $request, $id): Response
    {
        $profile = Profile::find($id);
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

    /**
     * Transform the resource into an array.
     *
     * @param Language $language
     * @return array
     */
    public function languageToArray(SpokenLanguage $language)
    {
        return [
            'id' => $language->id,
            'label' => $language->label,
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenent/profile/languages/{id}",
     *   summary="add and assign languages",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="languages object",
     *         @OA\Parameter(name="language_id"),
     *         @OA\Parameter(name="label"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function addAndAssignLanguage(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();

        if ($request->has('item_id') && !is_null($request->item_id)) {
            $isLanguageAlreadyAssigned = DB::table('profiles_languages')->where([
                ["profile_id", $id],
                ["language_id", $request->item_id]
            ])->exists();

            if ($isLanguageAlreadyAssigned) {
                return ResponseBuilder::asError(400)->withMessage('language_already_assigned')->build();
            }
            $profile->languages()->attach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('language_assigned_successfully')->build();
        }

        if ($request->has('label') && !is_null($request->label)) {
            $data = array('label' => $request->label);
            $language = Language::create($data);
            $profile->languages()->attach($language->id);
            return ResponseBuilder::asSuccess()->withData(["message" => 'language_assigned_successfully', "id" => $language->id])->build();
        }
        return ResponseBuilder::asError(404)->withMessage('language_not_found')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenent/profile/languages/{id}",
     *   summary="detach languages",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="languages object",
     *         @OA\Parameter(name="language_id"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function deselectLanguage(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
        if ($request->has('item_id') && !is_null($request->item_id)) {
            $profile->languages()->detach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('language_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(404)->withMessage('language_deletion_failed')->build();
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/profile/superspecialities/{id}",
     *     summary="Get List of super specialities",
     *     tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function listProfileSuperSpecialities(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $lang = $cabinet->apps_lang;
        $user = Auth::user();
        $specialities_ids = UserSpecialities::where('doctor_id', $user->id)->pluck('speciality_id');
        if ($request->has('keyword')) {
            switch ($lang) {
                case 'fr' :
                    $superspecialities = SuperSpeciality::where('name_fr', 'ilike', '%' . $request->keyword . '%')->whereIn('speciality_id', $specialities_ids)->get();
                    break;
                case 'en':
                    $superspecialities = SuperSpeciality::where('name_en', 'ilike', '%' . $request->keyword . '%')->whereIn('speciality_id', $specialities_ids)->get();
                    break;
                case 'ar':
                    $superspecialities = SuperSpeciality::where('name_ar', 'ilike', '%' . $request->keyword . '%')->whereIn('speciality_id', $specialities_ids)->get();
                    break;
            }
        } else {
            $superspecialitiesID = DB::table('profiles_super_specialities')->where('profile_id', $id)->pluck('super_speciality_id');
            $superspecialities = SuperSpeciality::whereIn('id', $superspecialitiesID)->get();
        }
        $data = [];
        $data['data'] = [];
        if ($superspecialities) {
            foreach ($superspecialities as $superspeciality) {
                $data['data'][] = $this->superSpecialityToArray($superspeciality, $tenantID);
            }
        }
        $data = array_merge($data, ['total' => count($superspecialities)]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param SuperSpeciality $superSpeciality
     * @param $tenantID
     * @return array
     */
    public function superSpecialityToArray(SuperSpeciality $superSpeciality, $tenantID): array
    {
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $lang = $cabinet->apps_lang;
        $label = '';
        switch ($lang) {
            case 'fr' :
                $label = $superSpeciality->name_fr;
                break;
            case 'en':
                $label = $superSpeciality->name_en;
                break;
            case 'ar':
                $label = $superSpeciality->name_ar;
                break;
        }
        return [
            'id' => $superSpeciality->id,
            'label' => $label,
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenent/profile/superspecialities/{id}",
     *   summary="add and assign super specialities",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="languages object",
     *         @OA\Parameter(name="super_speciality_id"),
     *         @OA\Parameter(name="label"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function addAndAssignSuperSpeciality(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();

        if ($request->has('item_id') && !is_null($request->item_id)) {
            $isSuperSpecialityAlreadyAssigned = ProfileSuperSpeciality::where([
                ["profile_id", $id],
                ["super_speciality_id", $request->item_id]
            ])->exists();

            if ($isSuperSpecialityAlreadyAssigned) {
                return ResponseBuilder::asError(400)->withMessage('super_speciality_already_assigned')->build();
            }
            ProfileSuperSpeciality::create(
                ['profile_id' => $id, 'super_speciality_id' => $request->item_id]
            );
            tenantCacheFlush('me');
            //$profile->super_specialities()->attach($request->item_id);
            return ResponseBuilder::asSuccess()->withMessage('super_speciality_assigned_successfully')->build();
        }

        if ($request->has('label') && !is_null($request->label)) {
            $data = array('label' => $request->label);
            $super_speciality = SuperSpecialities::create($data);
            $profile->super_specialities()->attach($super_speciality->id);
            return ResponseBuilder::asSuccess()->withData(["message" => 'super_speciality_assigned_successfully', "id" => $super_speciality->id])->build();
        }
        return ResponseBuilder::asError(404)->withMessage('super_speciality_not_found')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenent/profile/superspecialities/{id}",
     *   summary="detach super speciality",
     *   tags={"PROFILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="profile id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="super speciality object",
     *         @OA\Parameter(name="super_speciality_id"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function deselectSuperSpeciality(Request $request, $id): Response
    {
        $profile = Profile::find($id);
        if (!$profile) return ResponseBuilder::asError(404)->withMessage('profile_not_found')->build();
        if ($request->has('item_id') && !is_null($request->item_id)) {
            $profile->super_specialities()->detach($request->item_id);

            tenantCacheFlush('me');
            return ResponseBuilder::asSuccess()->withMessage('super_speciality_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(404)->withMessage('super_speciality_deletion_failed')->build();
    }

    /**
     * @OA\Put(
     *   path="/api/tenant/otherplaces/{id}",
     *   summary="Update otherplace",
     *     @OA\Parameter(
     *         name="other_place_id",
     *         in="path",
     *         required=true,
     *         description="other place id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $profile_id
     * @param Request $request
     * @return Response
     */
    public function updateOtherPlace($id, Request $request): Response
    {
        $rules = [
            'label' => 'string|nullable',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $other_place = OtherPlace::find($id);
        if (!$other_place) return ResponseBuilder::asError(404)->withMessage('other_place_not_found')->build();

        $other_place->update($request->all());
        $other_place->save();
        return ResponseBuilder::asSuccess(200)->withMessage('other_place_updated_successfully')->build();
    }

    /**
     * @OA\Put(
     *   path="/api/tenant/certifications/{id}",
     *   summary="Update certifications",
     *     @OA\Parameter(
     *         name="certification_id",
     *         in="path",
     *         required=true,
     *         description="certification id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $profile_id
     * @param Request $request
     * @return Response
     */
    public function updateCertification($id, Request $request): Response
    {
        $rules = [
            'label' => 'string|nullable',
            'year' => 'numeric|nullable'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $certification = Certification::find($id);
        if (!$certification) return ResponseBuilder::asError(404)->withMessage('certification_not_found')->build();

        $certification->update($request->all());

        return ResponseBuilder::asSuccess(200)->withMessage('certification_updated_successfully')->build();
    }
}
