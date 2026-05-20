<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Payment;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class PaymentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth']);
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
            'comment' => 'nullable|string'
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

        InvoiceHistory::create([
            'invoice_id' => $invoiceId,
            'user_id' => auth()->id(),
            'action' => 'Ajout de paiement',
            'details' => "Montant: " . $request->amount . " | Mode: " . $request->payment_method
        ]);

        return ResponseBuilder::asSuccess()->withData($payment)->build();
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
            'comment' => 'nullable|string'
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

        InvoiceHistory::create([
            'invoice_id' => $payment->invoice_id,
            'user_id' => auth()->id(),
            'action' => 'Modification de paiement',
            'details' => "Nouveau montant: " . $request->amount
        ]);

        return ResponseBuilder::asSuccess()->withData($payment)->build();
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
}
