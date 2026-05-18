<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Invoice;
use App\Services\InvoiceDocument\Create as CreateDocument;
use App\Services\InvoiceDocument\Destroy as DestroyDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class InvoiceDocumentsController extends Controller
{

    /**
     * Create a new InvoiceController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:invoices-list', ['only' => ['all', 'downloadUrl']]);
        $this->middleware('permission:invoices-create', ['only' => ['store']]);
        $this->middleware('permission:invoices-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{cabinet_id}/invoices/{id}/documents",
     *   tags={"BACKOFFICE"},
     *   summary="Get invoice by id",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param string $cabinet_id
     * @param string $id
     */
    public function all($cabinet_id, $id)
    {
        $invoice = Invoice::where(['id' => $id, 'cabinet_id' => $cabinet_id])->first()->documents()->get();
        return ResponseBuilder::asSuccess()->withData($invoice)->build();
    }

    /**
     *
     * @OA\DELETE(
     *   path="/api/backoffice/cabinets/{cabinet_id}/invoices/{invoice}/documents/{id}",
     *   tags={"BACKOFFICE"},
     *   summary="delete document invoice by id",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param string $cabinet_id
     * @param string $invoice
     * @param string $id
     */
    public function destroy($cabinet_id, $invoice, $id, Request $request)
    {
        $invoice = Invoice::where(['id' => $invoice, 'cabinet_id' => $cabinet_id])->first();
        if ($invoice) {
            $document = $invoice->documents()->find($id);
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
            "invoice with id $invoice, does not exist."
        );
    }


    /**
     * Get a temporal download url of the specified document.
     *
     * @param $consultation_id
     * @param int $id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function downloadUrl($cabinet_id, $invoice, $id, Request $request)
    {
        $invoice = Invoice::where(['id' => $invoice, 'cabinet_id' => $cabinet_id])->first();
        if ($invoice) {
            $document = $invoice->documents()->find($id);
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
            "invoice with id $invoice, does not exist."
        );
    }

    /**
     * @OA\Post(
     *   path="/api/backoffice/cabinets/{cabinet_id}/invoices/{invoice}/documents",
     *   summary="store documents invoice",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Bill object",
     *         @OA\JsonContent(ref="#/components/schemas/CabinetRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param string $cabinet_id
     * @param string $id
     * @param Request $request
     */
    public function store(Request $request, $cabinet_id, $invoice)
    {
        $invoice = Invoice::where(['id' => $invoice, 'cabinet_id' => $cabinet_id])->first();
        if(!$invoice) {
            return ResponseBuilder::asError(404)->withMessage(
                "invoice with id $invoice, does not exist."
            );
        }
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
        }

        if ($request->documents > 0) {
            for ($x = 0; $x < $request->documents; $x++) {
                $document_creator = new CreateDocument($invoice->id, $request, $x);
                $result = $document_creator->execute();
            }
        }
        return ResponseBuilder::asSuccess()->withData($invoice)->build();
    }
}
