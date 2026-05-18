<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\SuperSpeciality;
use App\Profile;
use App\User;
use App\ProfileDocument;
use App\Services\ProfileDocument\Create as CreateDocument;
use App\Services\ProfileDocument\Destroy as DestroyDocument;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class ProfileDocumentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @param $user_id
     * @param Request $request
     * @return Response
     */
    public function index($id, $user_id): Response
    {
        $cabinet = Cabinet::find($id);
    
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }
    
        $tenant = \Tenancy::find($cabinet->tenant_id);
    
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }
    
        $data = $tenant->run(function () use ($user_id) {
            $profile = Profile::firstOrCreate(['user_id' => $user_id]);
            $documents = ProfileDocument::where('profile_id', $profile->id)->get();
            return $documents->toArray();
        });
    
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }
    /**
     * Get a temporal download url of the specified document.
     *
     * @param $user_id
     * @param  $id
     * @param Request $request
     * @return Response
     */
    public function downloadUrl($id, $profile_id, $document_id, Request $request): Response
    {   
        $cabinet = Cabinet::find($id);
    
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }
    
        $tenant = \Tenancy::find($cabinet->tenant_id);
    
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }
    
        $result = $tenant->run(function () use ($profile_id, $id, $document_id, $request) {
            $profile = Profile::firstWhere('user_id', $profile_id);
            if (!$profile) {
                return [
                    'message' => "profile_with_user_id_does not exist."
                ];
            }
            $document = $profile->documents()->find($document_id);
            if (!$document) {
                return [
                    'error' => true,
                    'message' => "document_with_id_does_not_exist."
                ];
            }
    
            $download_url = $document->getDownloadUrl(
                $request->get('expiration', 3600)
            );
    
            return [
                'error' => false,
                'data' => [
                    'id' => $id,
                    'download_url' => $download_url,
                ]
            ];
        });

        if (isset($result['error']) && $result['error']) {
            return ResponseBuilder::asError(404)->withMessage($result['message'])->build();
        }
    
        return ResponseBuilder::asSuccess(200)->withData($result['data'])->build();
    
    }
/**
 * @OA\Post(
 *   path="/api/backoffice/cabinets/{cabinet_id}/profiles/{profile_id}/documents",
 *   summary="create documents for a profile inside a cabinet",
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
 *       @OA\Property(property="documentsid", type="array", @OA\Items(type="integer"))
 *     )
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description=" not found")
* )
 */
    public function store($id, $user_id, Request $request): Response
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }
    
        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }
    
        $request->validate([
            'file' => 'required|mimes:png,jpeg,jpg,m4v,avi,flv,mp4,mov',
            'file_name' => 'required',
            'size' => 'required|numeric|max:104857600', // 100 MB
        ]);
    
        $result = $tenant->run(function () use ($user_id, $request) {
            $profile = Profile::firstOrCreate(['user_id' => $user_id]);
            $file_type = $request->file('file')->extension();
    
            $profile_documents = ProfileDocument::where('profile_id', $profile->id);
            $profile_documents_image = clone $profile_documents;
            $profile_documents_image = $profile_documents_image->where('type', 'image')->get()->count();
            $profile_documents_video = clone $profile_documents;
            $profile_documents_video = $profile_documents_video->where('type', 'video')->get()->count();
    
            if (($file_type == 'png' || $file_type == 'jpeg' || $file_type == 'jpg') && $profile_documents_image > 5) {
                return ResponseBuilder::asError(422)->withMessage('profile_images_exceeded_limit')->build();
            }
    
            if (($file_type == 'm4v' || $file_type == 'avi' || $file_type == 'flv' || $file_type == 'mp4' || $file_type == 'mov') && $profile_documents_video > 1) {
                return ResponseBuilder::asError(422)->withMessage('profile_videos_exceeded_limit')->build();
            }
    
            $document_creator = new CreateDocument($profile->id, $user_id, $request);
            $result = $document_creator->execute();
    
            if ($result['success']) {
                return ResponseBuilder::asSuccess(200)->withData($result['data']['document']->toArray())->build();
            }
    
            return ResponseBuilder::asError(500)->withMessage($result['errors'])->build();
        });
    
        return $result;
    }
    
            /**
 * @OA\Delete(
 *   path="/api/backoffice/cabinets/{id}/profiles/{profile_id}/documents/{document_id}",
 *   summary="Delete documents for a profile inside a cabinet",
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
 *  *   @OA\Parameter(
 *     name="document_id",
 *     in="path",
 *     required=true,
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\RequestBody(
 *     @OA\JsonContent(
 *       @OA\Property(property="documentsid", type="array", @OA\Items(type="integer"))
 *     )
 *   ),
*   @OA\Response(response=200, description=" updated successfully"),
*   @OA\Response(response=400, description="Validation errors"),
*   @OA\Response(response=401, description="Unauthenticated"),
*   @OA\Response(response=403, description="Forbidden"),
*   @OA\Response(response=404, description=" not found")
* )
 */
    public function destroy($cabinet_id, $user_id, $document_id, Request $request): Response
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }
    
        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }
    
        $result = $tenant->run(function () use ($user_id, $document_id, $request) {
            $profile = Profile::firstWhere('user_id', $user_id);
            if (!$profile) {
                return [
                    'error' => true,
                    'message' => "profile_with_user_id_does_not_exist"
                ];
            }
    
            $document = $profile->documents()->find($document_id);
            if (!$document) {
                return [
                    'error' => true,
                    'message' => "document_with_id_does_not_exist"
                ];
            }
    
            $document_destroyer = new DestroyDocument($document, $request);
            $document_destroyer->execute();
    
            return [
                'error' => false,
                'message' => "deleted"
            ];
        });
    
        if (isset($result['error']) && $result['error']) {
            return ResponseBuilder::asError(404)->withMessage($result['message'])->build();
        }
    
        return ResponseBuilder::asSuccess(200)->withMessage($result['message'])->build();
    }
    

}
