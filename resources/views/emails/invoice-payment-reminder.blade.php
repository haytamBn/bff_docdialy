<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width"/>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title>Docdialy - Rappel de paiement</title>
    <style>
        body {
            background-color: #f6f8fb;
            font-family: Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            margin: 0;
            padding: 0;
            color: #2d3748;
        }
        .container {
            display: block;
            margin: 0 auto !important;
            max-width: 640px;
            padding: 16px;
            width: 640px;
        }
        .main {
            background: #ffffff;
            border-radius: 6px;
            width: 100%;
            border: 1px solid #edf2f7;
        }
        .wrapper {
            padding: 26px;
        }
        h2 {
            color: #492281;
            font-size: 20px;
            margin: 0 0 18px;
        }
        .highlight {
            background: #e8f8fb;
            border-left: 4px solid #50c6d9;
            border-radius: 4px;
            margin: 18px 0;
            padding: 14px;
        }
        .danger {
            background: #fff5f5;
            border-left-color: #d95050;
        }
        .details {
            border-collapse: collapse;
            margin-top: 18px;
            width: 100%;
        }
        .details td {
            border-bottom: 1px solid #edf2f7;
            padding: 9px 0;
        }
        .details td:first-child {
            color: #718096;
            width: 42%;
        }
        .amount {
            color: #492281;
            font-weight: bold;
        }
        .footer {
            color: #999999;
            font-size: 12px;
            margin-top: 14px;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    $cabinetName = optional($invoice->cabinet)->name ?? 'votre cabinet';
    $dueDate = $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d/m/Y') : '-';
    $paidAmount = $invoice->payments ? $invoice->payments->sum('amount') : $invoice->payments()->sum('amount');
    $remainingAmount = max((float)$invoice->total - (float)$paidAmount, 0);
    $currency = $invoice->devise_code ?? 'MAD';
@endphp
<div class="container">
    <table class="main">
        <tr>
            <td class="wrapper">
                @if($reminderType === 'before_due')
                    <h2>Rappel d'échéance de facture</h2>
                    <p>Bonjour {{ $cabinetName }},</p>
                    <div class="highlight">
                        Il reste <strong>{{ $days }} jours</strong> avant l'échéance de votre facture.
                    </div>
                    <p>Nous vous invitons à régulariser le règlement avant la date limite afin d'éviter tout retard.</p>
                @else
                    <h2>Facture en retard</h2>
                    <p>Bonjour {{ $cabinetName }},</p>
                    <div class="highlight danger">
                        Votre facture est arrivée à échéance et présente un retard de
                        <strong>{{ $days }} {{ $days > 1 ? 'jours' : 'jour' }}</strong>.
                    </div>
                    <p>Nous vous remercions de procéder au règlement dès que possible.</p>
                @endif

                <table class="details">
                    <tr>
                        <td>Référence facture</td>
                        <td>{{ $invoice->reference }}</td>
                    </tr>
                    <tr>
                        <td>Date d'échéance</td>
                        <td>{{ $dueDate }}</td>
                    </tr>
                    <tr>
                        <td>Montant total</td>
                        <td>{{ number_format((float)$invoice->total, 2, ',', ' ') }} {{ $currency }}</td>
                    </tr>
                    <tr>
                        <td>Reste à payer</td>
                        <td class="amount">{{ number_format($remainingAmount, 2, ',', ' ') }} {{ $currency }}</td>
                    </tr>
                </table>

                <p style="margin-top: 22px;">
                    Si le paiement a déjà été effectué, vous pouvez ignorer ce message.
                </p>
                <p>Cordialement,<br/>L'équipe Docdialy</p>
            </td>
        </tr>
    </table>
    <div class="footer">
        &copy; {{ date('Y') }} Docdialy. Tous droits réservés.
    </div>
</div>
</body>
</html>
