<?php

namespace App\Services\ConfigTemplate;

use App\ConfigTemplate;
use App\ConfigTemplateMedia;
use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Create extends Service
{
    private $index;
    private $file;
    private $blob;
    private $token;
    private $source;
    private $width;
    private $height;
    private $style;

    public function __construct(Request $request, int $index)
    {
        parent::__construct($request);

        $this->index  = $index;
        $this->file   = $request->file("media_$index");
        $this->blob   = $request->input("blob_$index");
        $this->token  = $request->input("token_$index");
        $this->source = $request->input("source_$index");
        $this->width  = $request->input("width_$index");
        $this->height = $request->input("height_$index");
        $this->style  = $request->input("style_$index");
    }

    public function execute()
    {
        return $this->uploadMedia();
    }

    private function uploadMedia()
    {
        try {
            /** STEP 1 — Upload file */
            $source    = $this->source;  
            $blob      = $this->blob;
            $token     = $this->token;
            $width     = $this->width;
            $height    = $this->height;
            $style     = $this->style;

            $cabinetId = tenant('id');
            $extension = $this->file->getClientOriginalExtension();
            $timestamp = date('Ymd_His');
            $unique    = substr(md5(uniqid((string) rand(), true)), 0, 6);

            $folder    = "config_template/{$cabinetId}";
            $fileName  = "{$source}_{$timestamp}_{$unique}.{$extension}";

            $stored = Storage::putFileAs($folder, $this->file, $fileName);

            if (!$stored) {
                return $this->failure("Upload failed.");
            }

            $remoteUrl = Storage::url($stored);

            /** STEP 2 — Ensure config_template exists */
            $template = ConfigTemplate::first();
            if (!$template) {
                $template = ConfigTemplate::create([
                    'is_visible'      => false,
                    'header_content'  => null,
                    'footer_content'  => null,
                    'doctor_id'       => null,
                ]);
            }

            /** STEP 3 — Store DB record */
            $media = ConfigTemplateMedia::create([
                'config_template_id' => $template->id,
                'path'       => $stored,
                'public_url' => $remoteUrl,
                'source'     => $source,
                'token'      => $token,
                'width'      => $width,
                'height'     => $height,
                'style'      => $style,
            ]);

            /** STEP 4 — Return success */
            return $this->success([
                'blob'  => $blob,
                'token' => $token,
                'media' => $media,
            ]);

        } catch (\Exception $e) {
            return $this->failure($e->getMessage());
        }
    }

    /**
     * Success response wrapper.
     */
    private function success(array $data)
    {
        return [
            'success' => true,
            'data'    => $data,
            'errors'  => [],
        ];
    }

    /**
     * Failure response wrapper.
     */
    private function failure(string $message)
    {
        return [
            'success' => false,
            'data'    => [],
            'errors'  => [$message],
        ];
    }
}
