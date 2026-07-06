<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Payment;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceHistory;
use App\Models\Central\PaymentAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class PaymentController extends Controller
{
    private const ATTACHMENT_MIMES = 'pdf,doc,docx,xls,xlsx,xlt,csv,ppt,pptx,txt,png,jpeg,jpg,webp,gif';

    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth']);
        $this->middleware('permission:invoices-create', ['only' => ['store']]);
        $this->middleware('permission:invoices-edit', ['only' => ['update']]);
        $this->middleware('permission:invoices-delete', ['only' => ['destroy']]);
    }

    public function store(Request $request, $invoiceId)
    {
        $invoice = Invoice::find($invoiceId);
        if (!$invoice) {
            return ResponseBuilder::asError(404)->withMessage('Invoice not found')->build();
        }

        $v = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'transaction_reference' => 'nullable|string',
            'comment' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:' . self::ATTACHMENT_MIMES . '|max:10240'
        ]);

        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $totalPaid = $invoice->payments()->sum('amount');
        $remaining = $invoice->total - $totalPaid;

        if ($request->amount > $remaining) {
            return ResponseBuilder::error(422, [], ['amount' => ['Amount exceeds remaining balance.']]);
        }

        $payment = new Payment($request->only([
            'amount', 'payment_date', 'payment_method', 'transaction_reference', 'comment'
        ]));
        $payment->invoice_id = $invoiceId;
        $payment->user_id = auth()->id();
        $payment->save();

        $this->storeAttachment($request, $payment);

        InvoiceHistory::create([
            'invoice_id' => $invoiceId,
            'user_id' => auth()->id(),
            'action' => 'Ajout de paiement',
            'details' => "Montant: " . $request->amount . " | Mode: " . $request->payment_method
        ]);

        return ResponseBuilder::asSuccess()->withData($this->paymentToArray($payment))->build();
    }
    
    public function update(Request $request, $id)
    {
        $payment = Payment::find($id);
        if (!$payment) {
            return ResponseBuilder::asError(404)->withMessage('Payment not found')->build();
        }

        $v = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'transaction_reference' => 'nullable|string',
            'comment' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:' . self::ATTACHMENT_MIMES . '|max:10240'
        ]);

        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        
        $invoice = $payment->invoice;
        $totalPaid = $invoice->payments()->where('id', '!=', $payment->id)->sum('amount');
        $remaining = $invoice->total - $totalPaid;
        
        if ($request->amount > $remaining) {
            return ResponseBuilder::error(422, [], ['amount' => ['Amount exceeds remaining balance.']]);
        }

        $payment->update($request->only([
            'amount', 'payment_date', 'payment_method', 'transaction_reference', 'comment'
        ]));

        $this->storeAttachment($request, $payment);

        InvoiceHistory::create([
            'invoice_id' => $payment->invoice_id,
            'user_id' => auth()->id(),
            'action' => 'Modification de paiement',
            'details' => "Nouveau montant: " . $request->amount
        ]);

        return ResponseBuilder::asSuccess()->withData($this->paymentToArray($payment))->build();
    }

    public function destroy($id)
    {
        $payment = Payment::find($id);
        if (!$payment) {
            return ResponseBuilder::asError(404)->withMessage('Payment not found')->build();
        }
        $invoiceId = $payment->invoice_id;
        $amount = $payment->amount;
        $payment->delete();

        InvoiceHistory::create([
            'invoice_id' => $invoiceId,
            'user_id' => auth()->id(),
            'action' => 'Suppression de paiement',
            'details' => "Montant supprimé: " . $amount
        ]);

        return ResponseBuilder::asSuccess()->withMessage('Payment deleted')->build();
    }

    private function storeAttachment(Request $request, Payment $payment)
    {
        if (!$request->hasFile('attachment')) {
            return null;
        }

        $file = $request->file('attachment');
        $path = "payments/{$payment->invoice_id}/{$payment->id}";
        $fileName = time() . '-' . $file->getClientOriginalName();
        $fileType = $file->getClientOriginalExtension();
        $mimeType = $file->getMimeType();
        $fileSize = $file->getSize();
        $publicUrl = null;

        try {
            $uploadResult = Storage::putFileAs($path, $file, $fileName);

            if (!$uploadResult) {
                return null;
            }

            $publicUrl = Storage::url($uploadResult);
        } catch (\Throwable $exception) {
            $publicPath = "payment-attachments/{$payment->invoice_id}/{$payment->id}";
            $publicDirectory = public_path($publicPath);

            if (!file_exists($publicDirectory)) {
                mkdir($publicDirectory, 0755, true);
            }

            $file->move($publicDirectory, $fileName);
            $path = $publicPath;
            $publicUrl = url("{$publicPath}/{$fileName}");
        }

        return PaymentAttachment::create([
            'payment_id' => $payment->id,
            'uploaded_by' => auth()->id(),
            'file_name' => $fileName,
            'file_path' => $path,
            'file_type' => $fileType,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'public_url' => $publicUrl,
        ]);
    }

    private function paymentToArray(Payment $payment): array
    {
        $payment->load('attachments');

        return array_merge($payment->toArray(), [
            'attachments' => $payment->attachments->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'file_name' => $attachment->file_name,
                    'file_type' => $attachment->file_type,
                    'mime_type' => $attachment->mime_type,
                    'file_size' => $attachment->file_size,
                    'public_url' => $attachment->public_url,
                    'download_url' => $attachment->public_url,
                    'created_at' => $attachment->created_at,
                ];
            })->values(),
        ]);
    }
}
