<?php

namespace App\Services\ProfileDocument;

use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Update extends Service
{
    private $document;

    public function __construct($document, Request $request)
    {
        parent::__construct($request);
        $this->document = $document;
    }

    /**
     * Main execute function.
     * update_name()
     * update_comment()
     */
    public function execute()
    {
        $this->update_comment($this->request);
        $this->update_name($this->request);
        $this->document->save();
        $this->update_result(
            $this->result['success'],
            [ 'document' => $this->document ],
            []
        );

        return parent::execute($this->request);
    }

    /**
     * Update name in DB.
     * Update name in cloud storage.
     */
    private function update_name($request) : void
    {
        if ($request->has('file_name')) {
          return true;
        }

        $new_name = $request->file_name;
        $extension = $this->get_file_extension(
            $this->document->name
        );
        $full_new_name = $new_name . $extension;

        if ($full_new_name !== $this->document->name)
        {
            $this->update_file_name($full_new_name);
            $this->document->update([
                'name' => $full_new_name,
            ]);
        }
    }

    /**
     * Update name in cloud storage.
     */
    private function update_file_name($new_name) : Bool
    {
        $success = false;
        $path = $this->document->path;
        $old_name = $this->document->name;
        $old_path = "$path/$old_name";
        $new_path = "$path/$new_name";
        $success = Storage::move($old_path, $new_path);
        $this->update_result($success, [], []);
        return $success;
    }

    private function get_file_extension($full_name)
    {
        $full_name_array = explode('.', $full_name);
        if (count($full_name_array) > 1)
        {
            $extension = '.' . end($full_name_array);
        } else
        {
            $extension = '';
        }

        return $extension;
    }

    private function update_comment($request)
    {
        $this->document->update([
            'comment' => $request->get(
                'comment', $this->document->comment
            ),
        ]);
    }

    private function update_result(Bool $success, Array $data, Array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }
}
