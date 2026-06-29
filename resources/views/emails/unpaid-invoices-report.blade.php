<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width"/>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title>Docdialy - Rapport mensuel des factures impayées</title>
    <style>
        body {
            background-color: #f6f6f6;
            font-family: sans-serif;
            font-size: 14px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .container {
            display: block;
            margin: 0 auto !important;
            max-width: 680px;
            padding: 10px;
            width: 680px;
        }
        .content {
            box-sizing: border-box;
            display: block;
            margin: 0 auto;
            max-width: 680px;
            padding: 10px;
        }
        .main {
            background: #ffffff;
            border-radius: 3px;
            width: 100%;
        }
        .wrapper {
            box-sizing: border-box;
            padding: 20px;
        }
        h2 {
            color: #2b6cb0;
            font-size: 20px;
            margin-bottom: 20px;
        }
        table.invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table.invoice-table th, table.invoice-table td {
            border: 1px solid #e2e8f0;
            padding: 8px;
            text-align: left;
            font-size: 12px;
        }
        table.invoice-table th {
            background-color: #f7fafc;
            color: #4a5568;
            font-weight: bold;
        }
        .text-red {
            color: #e53e3e;
            font-weight: bold;
        }
        .footer {
            clear: both;
            margin-top: 10px;
            text-align: center;
            width: 100%;
            color: #999999;
            font-size: 12px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="content">
        <table class="main">
            <tr>
                <td class="wrapper">
                    <h2>Rapport mensuel des factures impayées</h2>
                    <p>Bonjour,</p>
                    <p>Veuillez trouver ci-dessous la liste de toutes les factures avec un reste à payer à la date du {{ date('d/m/Y') }}.</p>

                    @if(count($unpaidInvoices) > 0)
                        <table class="invoice-table">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Cabinet</th>
                                    <th>Date Fact.</th>
                                    <th>Échéance</th>
                                    <th>Total TTC</th>
                                    <th>Reste à Payer</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($unpaidInvoices as $inv)
                                    <tr>
                                        <td>{{ $inv->reference }}</td>
                                        <td>{{ optional($inv->cabinet)->name ?? '—' }}</td>
                                        <td>{{ $inv->created_at ? $inv->created_at->format('d/m/Y') : '—' }}</td>
                                        <td>{{ $inv->due_date ? \Carbon\Carbon::parse($inv->due_date)->format('d/m/Y') : '—' }}</td>
                                        <td>{{ number_format($inv->total, 2) }} {{ $inv->devise_code ?? 'MAD' }}</td>
                                        <td class="text-red">{{ number_format($inv->total - $inv->payments->sum('amount'), 2) }} {{ $inv->devise_code ?? 'MAD' }}</td>
                                        <td>
                                            @if($inv->status === 'overdue')
                                                <span class="text-red">En retard (overdue)</span>
                                            @elseif($inv->status === 'partially_paid')
                                                <span>Partiellement payée</span>
                                            @elseif($inv->status === 'pending')
                                                <span>En attente (pending)</span>
                                            @else
                                                <span>{{ $inv->status }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p style="color: #48bb78; font-weight: bold; margin-top: 20px;">Aucune facture impayée pour le moment.</p>
                    @endif
                </td>
            </tr>
        </table>
        <div class="footer">
            &copy; {{ date('Y') }} Docdialy. Tous droits réservés.
        </div>
    </div>
</div>
</body>
</html>
