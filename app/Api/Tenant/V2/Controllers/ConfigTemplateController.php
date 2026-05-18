<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\ConfigTemplate;
use App\ConfigTemplateMedia;
use App\Services\ConfigTemplate\Create as CreateMedia;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ConfigTemplateController extends Controller
{
    public function show(Request $request): Response
    {
        $template = ConfigTemplate::with('media')->first();

        if (!$template) {
            return ResponseBuilder::asSuccess()->withData(null)->build();
        }

        $expiration = intval($request->get('expiration', 3600));

        $header = $template->header_content ?? '';
        $footer = $template->footer_content ?? '';

        $mediaList = [];

        foreach ($template->media as $media) 
        {
            $signedUrl = $media->getTemporaryUrl($expiration);
            $token     = $media->token;
            $style     = $media->style;

            $imgTag = "<img src=\"{$signedUrl}\" width=\"{$media->width}\" height=\"{$media->height}\" alt=\"\" style=\"{$style}\" />";

            $header = str_replace($token, $imgTag, $header);
            $footer = str_replace($token, $imgTag, $footer);

            $mediaList[] = [
                'token'  => $token,
                'path'   => $media->path,        
                'source' => $media->source,
                'width'  => $media->width,
                'height' => $media->height,
                'style'  => $style,
                'url'    => $signedUrl,
            ];
        }

        return ResponseBuilder::asSuccess()->withData([
            'id'              => $template->id,
            'is_visible'      => $template->is_visible,
            'header_content'  => $header,
            'footer_content'  => $footer,
            'media'           => $mediaList, 
        ])->build();
    }


    public function store(Request $request): Response
    {
        $rules = [
            'is_visible'      => 'required|boolean',
            'header_content'  => 'nullable|string',
            'footer_content'  => 'nullable|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $template = ConfigTemplate::first();

        if (!$template) {
            $template = ConfigTemplate::create([
                'is_visible'      => false,
                'header_content'  => null,
                'footer_content'  => null,
                'doctor_id'       => null,
            ]);
        }

        $template->update([
            'is_visible'     => $request->is_visible,
            'header_content' => $request->header_content,
            'footer_content' => $request->footer_content,
        ]);

        $this->cleanupUnusedMedia($template);

        return ResponseBuilder::asSuccess()
            ->withData($template->toArray())
            ->build();
    }

    private function cleanupUnusedMedia(ConfigTemplate $template)
    {
        $usedTokens = [];

        $content = ($template->header_content ?? '') . ' ' . ($template->footer_content ?? '');

        preg_match_all('/@img_[a-zA-Z0-9_]+/', $content, $matches);

        if (isset($matches[0])) {
            $usedTokens = $matches[0];
        }

        $allMedia = $template->media()->get();

        foreach ($allMedia as $media) {

            if (!in_array($media->token, $usedTokens)) {

                if ($media->path && Storage::exists($media->path)) {
                    Storage::delete($media->path);
                }

                $media->delete();
            }
        }
    }

    public function upload(Request $request)
    {
        $count = intval($request->input('count', 0));

        if ($count <= 0) {
            return ResponseBuilder::error(422, [], ['No media uploaded']);
        }

        $map = [];

        for ($i = 0; $i < $count; $i++) {
            $validator = Validator::make($request->all(), [
                "media_$i"  => "required|file|mimes:jpg,jpeg,png,webp|max:20480",
                "blob_$i"   => "required|string",
                "token_$i"  => "required|string",
                "source_$i" => "required|in:header,footer",
                "width_$i"  => "string",
                "height_$i" => "string",
                "style_$i"   => "string",
            ]);

            if ($validator->fails()) {
                return ResponseBuilder::error(422, [], $validator->errors()->messages());
            }

            $service = new CreateMedia($request, $i);
            $result = $service->execute();

            if (!$result['success']) {
                return ResponseBuilder::error(500, [], $result['errors']);
            }

            $map[] = [
                'blob'  => $result['data']['blob'],
                'token' => $result['data']['token'],
            ];
        }

        return ResponseBuilder::asSuccess()->withData(['map' => $map])->build();
    }
}
