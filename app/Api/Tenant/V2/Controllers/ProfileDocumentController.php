<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Profile;
use App\ProfileDocument;
use App\Services\ProfileDocument\Create as CreateDocument;
use App\Services\ProfileDocument\Destroy as DestroyDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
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
    public function index($user_id, Request $request): Response
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $profile = Profile::firstOrCreate(['user_id' => $user_id]);
        $documents = ProfileDocument::where('profile_id', $profile->id)->orderBy($order_by, $order)->paginate($offset);
        $data = array_merge($documents->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess(200)->withData($data)->build();

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param $user_id
     * @param Request $request
     * @return Response
     */
    public function store($user_id, Request $request): Response
    {
        $rules = [
            'file' => 'required|mimes:png,jpeg,jpg,m4v,avi,flv,mp4,mov',
            'file_name' => 'required',
            'size' => 'required|numeric|max:104857600', //100mb
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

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

    }

    /**
     * Get a temporal download url of the specified document.
     *
     * @param $user_id
     * @param  $id
     * @param Request $request
     * @return Response
     */
    public function downloadUrl($user_id, $id, Request $request): Response
    {
        $profile = Profile::firstWhere('user_id', $user_id);
        if ($profile) {
            $document = $profile->documents()->find($id);
            if ($document) {
                $download_url = $document->getDownloadUrl(
                    $request->get('expiration', 3600)
                );

                return ResponseBuilder::asSuccess(200)->withData([
                    'id' => $id,
                    'download_url' => $download_url,
                ])->build();
            }
            return ResponseBuilder::asError(404)->withMessage(
                "Document with id $id, does not exist."
            );
        }
        return ResponseBuilder::asError(404)->withMessage(
            "Profile with id, does not exist."
        );
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param  $user_id
     * @param  $id
     * @return Response
     */
    public function update($user_id, $id, Request $request): Response
    {
        $profile = Profile::firstWhere('user_id', $user_id);
        if ($profile) {
            $document = $profile->documents()->find($id);
            if ($document) {
                $document->comment = $request->get('comment', $document->comment);
                $document->save();

                return ResponseBuilder::asSuccess(200)->withData(
                    $document->toArray()
                )->build();
            }
            return ResponseBuilder::asError(404)->withMessage(
                "Document with id $id, does not exist."
            );
        }
        return ResponseBuilder::asError(404)->withMessage(
            "Profile with id, does not exist."
        );
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param $user_id
     * @param  $id
     * @param Request $request
     * @return Response
     */
    public function destroy($user_id, $id, Request $request): Response
    {
        $profile = Profile::firstWhere('user_id', $user_id);
        if ($profile) {
            $document = $profile->documents()->find($id);
            if ($document) {
                $document_destroyer = new DestroyDocument($document, $request);
                $result = $document_destroyer->execute();

                return ResponseBuilder::asSuccess(201)->build();
            }
            return ResponseBuilder::asError(404)->withMessage(
                "Document with id $id, does not exist."
            );
        }
        return ResponseBuilder::asError(404)->withMessage(
            "Profile with id, does not exist."
        );
    }
}
