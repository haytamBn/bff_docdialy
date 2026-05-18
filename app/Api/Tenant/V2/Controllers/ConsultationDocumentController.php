<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Consultation;
use App\ConsultationDocument;
use App\Http\Controllers\Controller;
use App\Services\ConsultationDocument\Create as CreateDocument;
use App\Services\ConsultationDocument\Destroy as DestroyDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ConsultationDocumentController extends Controller
{

    /**
     * Display a listing of the resource.
     *
     *
     */
    public function __construct()
    {
        $this->middleware('permission:consultation-list|consultation-create|consultation-edit|consultation-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:consultation-create', ['only' => ['store']]);
        $this->middleware('permission:consultation-edit', ['only' => ['update']]);
        $this->middleware('permission:consultation-delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of the resource.
     *
     * @param $consultation_id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function index($consultation_id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $consultation = Consultation::find($consultation_id);
        if ($consultation) {
            $documents = ConsultationDocument::where('consultation_id', $consultation_id)->orderBy($order_by, $order)->paginate($offset);
            $data = array_merge($documents->toArray(), ['order_by' => $order_by, 'order' => $order]);

            return ResponseBuilder::asSuccess(200)->withData($data)->build();
        }
        return ResponseBuilder::asError(400)->withMessage($consultation->errors());

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param $consultation_id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function store($consultation_id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        if ($request->documents > 0) {
            for ($x = 0; $x < $request->documents; $x++) {
                $rulesDocument = [
                    'documents_file_' . $x => 'mimes:pdf,doc,docx,xls,xlsx,xlt,png,jpeg,jpg,dcm,DCM',
                    'documents_file_name_' . $x => 'string',
                    'documents_size_' . $x => 'numeric|max:10485760',
                ];
                $v = Validator::make($request->all(), $rulesDocument);
                if ($v->fails()) {
                    return ResponseBuilder::error(422, [], $v->errors()->messages());
                }
            }
            for ($x = 0; $x < $request->documents; $x++) {
                $document_creator = new CreateDocument($consultation_id, $request, $x);
                $result = $document_creator->execute();
            }

            if ($result['success']) {
                return ResponseBuilder::asSuccess(200)->withData($result['data']['document']->toArray())->build();
            }
        }
        return ResponseBuilder::asError(500)->withMessage($result['errors'])->build();

    }

    /**
     * Get a temporal download url of the specified document.
     *
     * @param $consultation_id
     * @param int $id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function downloadUrl($consultation_id, $id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $consultation = Consultation::find($consultation_id);
        if ($consultation) {
            $document = $consultation->documents()->find($id);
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
            "Consultation with id $consultation_id, does not exist."
        );
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $patient_id
     * @param int $id
     * @return Response
     */
    // public function update($patient_id, $id, Request $request)
    // {
    // $patient = Patient::find($patient_id);
    // if ($patient)
    // {
    // $document = $patient->documents()->find($id);
    // if ($document)
    // {
    // // $document_updater = new UpdateDocument($document, $request);
    // // $result = $document_updater->execute();
    // //
    // // return ResponseBuilder::asSuccess(200)->withData(
    // // $result['data']['document']->toArray()
    // // )->build();
    // $document->comment = $request->get('comment', $document->comment);
    // $document->save();
    //
    // return ResponseBuilder::asSuccess(200)->withData(
    // $document->toArray()
    // )->build();
    // } else
    // {
    // return ResponseBuilder::asError(404)->withMessage(
    // "Document with id $id, does not exist."
    // );
    // }
    // } else
    // {
    // return ResponseBuilder::asError(404)->withMessage(
    // "Patient with id $patient_id, does not exist."
    // );
    // }
    // }

    /**
     * Remove the specified resource from storage.
     *
     * @param $consultation_id
     * @param int $id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function destroy($consultation_id, $id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $consultation = Consultation::find($consultation_id);
        if ($consultation) {
            $document = $consultation->documents()->find($id);
            if ($document) {
                $document_destroyer = new DestroyDocument($document, $request);
                $result = $document_destroyer->execute();

                return ResponseBuilder::asSuccess(200)->withData($result)->build();
            }
            return ResponseBuilder::asError(404)->withMessage(
                "Document with id $id, does not exist."
            );
        }
        return ResponseBuilder::asError(404)->withMessage(
            "Consultation with id $consultation_id, does not exist."
        );
    }
}
