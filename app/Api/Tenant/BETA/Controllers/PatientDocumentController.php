<?php

namespace App\Api\Tenant\BETA\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralSharedDocuments;
use App\Patient;
use App\PatientDocument;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class PatientDocumentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @param $patient_id
     * @param  Request  $request
     * @return Response
     */
    public function index($patient_id, Request $request): Response
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $patient = Patient::find($patient_id);
        if (!$patient) {
            return ResponseBuilder::asError(400)->withMessage('patient_not_found.')->build();
        }

        $documents = PatientDocument::with(['centralSharedDocument.centralPatient'])
            ->where('patient_id', $patient_id)
            ->where('is_temp', false);

        if ($request->filled('keyword')) {
            //$documents = $documents->where('name', $request->keyword);
            $documents = $documents->where('name', 'ILIKE', "%" . $request->keyword . "%");
        }

        if ($request->filled('is_shared')) {
            $shared_ids_query = CentralSharedDocuments::where('tenant_id', tenant('id'))
                ->pluck('tenant_document_id');

            if (filter_var($request->is_shared, FILTER_VALIDATE_BOOLEAN)) {
                $documents = $documents->whereIn('id', $shared_ids_query);
            } else {
                $documents = $documents
                    ->where(function ($q) use ($shared_ids_query) {
                        $q->whereNotIn('id', $shared_ids_query)
                            ->orWhereNull('medical_document_category_id');
                    });
            }
        }

        $documents = $documents->orderBy($order_by, $order)
            ->paginate($offset, ['*'], 'page', $page);
        foreach ($documents as $key => $document) {
            $documents[$key]['central_patient_first_name'] = optional(optional($document->centralSharedDocument)->centralPatient)->first_name;
            $documents[$key]['central_patient_last_name'] = optional(optional($document->centralSharedDocument)->centralPatient)->last_name;
            $documents[$key]['category_name_fr'] = optional($document->medicalDocumentCategory)->name_fr;
            $documents[$key]['category_name_en'] = optional($document->medicalDocumentCategory)->name_en;
            $documents[$key]['category_name_ar'] = optional($document->medicalDocumentCategory)->name_ar;
        }
        $data = array_merge($documents->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess(200)->withData($data)->build();

    }
}
