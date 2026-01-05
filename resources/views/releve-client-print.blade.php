<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relevé Client - {{ $client->nom_complet }}</title>
    <style>
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
            .releve-container {
                box-shadow: none;
                border: none;
            }
            .page-break {
                page-break-after: always;
            }
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .releve-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #2c3e50;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .header .subtitle {
            font-size: 18px;
            color: #7f8c8d;
            margin-bottom: 15px;
        }
        
        .magasin-info {
            font-size: 12px;
            color: #555;
            line-height: 1.6;
        }
        
        .client-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
            border-left: 4px solid #3498db;
        }
        
        .client-info h2 {
            font-size: 20px;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .client-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            font-size: 14px;
        }
        
        .client-details div {
            margin-bottom: 5px;
        }
        
        .client-details strong {
            display: inline-block;
            min-width: 120px;
            color: #555;
        }
        
        .periode-info {
            background: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #ffc107;
            font-size: 14px;
        }
        
        .periode-info strong {
            color: #856404;
        }
        
        .resume-section {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .resume-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            border-top: 3px solid #3498db;
        }
        
        .resume-card.positive {
            border-top-color: #27ae60;
        }
        
        .resume-card.negative {
            border-top-color: #e74c3c;
        }
        
        .resume-card .label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .resume-card .value {
            font-size: 20px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .resume-card.positive .value {
            color: #27ae60;
        }
        
        .resume-card.negative .value {
            color: #e74c3c;
        }
        
        .transactions-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        
        .transactions-table thead {
            background: #2c3e50;
            color: white;
        }
        
        .transactions-table th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
        }
        
        .transactions-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }
        
        .transactions-table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .transaction-vente {
            border-left: 3px solid #3498db;
        }
        
        .transaction-paiement {
            border-left: 3px solid #27ae60;
        }
        
        .transaction-annulee {
            opacity: 0.5;
            text-decoration: line-through;
        }
        
        .montant-positif {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .montant-negatif {
            color: #27ae60;
            font-weight: bold;
        }
        
        .solde-positif {
            color: #e74c3c;
        }
        
        .solde-negatif {
            color: #27ae60;
        }
        
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #eee;
            text-align: center;
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .actions {
            text-align: center;
            margin-top: 20px;
        }
        
        .btn-print {
            background: #3498db;
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 10px;
        }
        
        .btn-print:hover {
            background: #2980b9;
        }
        
        .btn-back {
            background: #95a5a6;
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-back:hover {
            background: #7f8c8d;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-vente {
            background: #3498db;
            color: white;
        }
        
        .badge-paiement {
            background: #27ae60;
            color: white;
        }
        
        .badge-annulee {
            background: #e74c3c;
            color: white;
        }
    </style>
</head>
<body>
    <div class="releve-container">
        <div class="header">
            <h1>{{ $nomMagasin }}</h1>
            <div class="subtitle">RELEVÉ DE COMPTE CLIENT</div>
            <div class="magasin-info">
                @if($adresseMagasin)
                    <div>{{ $adresseMagasin }}</div>
                @endif
                @if($telephoneMagasin)
                    <div>Tél: {{ $telephoneMagasin }}</div>
                @endif
                @if($emailMagasin)
                    <div>Email: {{ $emailMagasin }}</div>
                @endif
            </div>
        </div>
        
        <div class="client-info">
            <h2>Informations Client</h2>
            <div class="client-details">
                <div>
                    <strong>Nom complet:</strong> {{ $client->nom_complet }}
                </div>
                @if($client->telephone)
                <div>
                    <strong>Téléphone:</strong> {{ $client->telephone }}
                </div>
                @endif
                @if($client->email)
                <div>
                    <strong>Email:</strong> {{ $client->email }}
                </div>
                @endif
                @if($client->adresse)
                <div>
                    <strong>Adresse:</strong> {{ $client->adresse }}
                </div>
                @endif
                <div>
                    <strong>Date du relevé:</strong> {{ now()->format('d/m/Y H:i') }}
                </div>
            </div>
        </div>
        
        @if($dateDebut || $dateFin)
        <div class="periode-info">
            <strong>Période:</strong> 
            {{ $dateDebut ? \Carbon\Carbon::parse($dateDebut)->format('d/m/Y') : 'Début' }} 
            au 
            {{ $dateFin ? \Carbon\Carbon::parse($dateFin)->format('d/m/Y') : 'Fin' }}
        </div>
        @endif
        
        <div class="resume-section">
            @if($dateDebut)
            <div class="resume-card {{ $soldeInitial >= 0 ? 'positive' : 'negative' }}">
                <div class="label">Solde initial</div>
                <div class="value">
                    {{ number_format($soldeInitial, 3, ',', ' ') }} DT
                </div>
            </div>
            @endif
            <div class="resume-card positive">
                <div class="label">Total ventes</div>
                <div class="value">{{ number_format($totalVentes, 3, ',', ' ') }} DT</div>
            </div>
            <div class="resume-card negative">
                <div class="label">Total paiements</div>
                <div class="value">{{ number_format($totalPaiements, 3, ',', ' ') }} DT</div>
            </div>
            <div class="resume-card {{ $soldeFinal >= 0 ? 'positive' : 'negative' }}">
                <div class="label">Solde final</div>
                <div class="value">{{ number_format($soldeFinal, 3, ',', ' ') }} DT</div>
            </div>
        </div>
        
        <h3 style="margin-bottom: 15px; color: #2c3e50;">Historique des transactions</h3>
        
        @if($historique->count() === 0)
        <div style="text-align: center; padding: 40px; color: #7f8c8d;">
            Aucune transaction enregistrée pour cette période
        </div>
        @else
        <table class="transactions-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Débit</th>
                    <th>Crédit</th>
                    <th>Solde</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historique as $transaction)
                <tr class="transaction-{{ $transaction['type'] }} {{ $transaction['annulee'] ?? false ? 'transaction-annulee' : '' }}">
                    <td>{{ \Carbon\Carbon::parse($transaction['date'])->format('d/m/Y H:i') }}</td>
                    <td>
                        <span class="badge badge-{{ $transaction['type'] }}">
                            {{ $transaction['type'] === 'vente' ? 'Vente' : 'Paiement' }}
                        </span>
                        @if($transaction['annulee'] ?? false)
                            <span class="badge badge-annulee">Annulée</span>
                        @endif
                    </td>
                    <td>
                        {{ $transaction['description'] }}
                        @if($transaction['notes'] ?? null)
                            <br><small style="color: #7f8c8d;">{{ $transaction['notes'] }}</small>
                        @endif
                    </td>
                    <td class="{{ $transaction['montant_negatif'] ? '' : 'montant-positif' }}">
                        @if(!$transaction['montant_negatif'])
                            {{ number_format($transaction['montant'], 3, ',', ' ') }} DT
                        @else
                            -
                        @endif
                    </td>
                    <td class="{{ $transaction['montant_negatif'] ? 'montant-negatif' : '' }}">
                        @if($transaction['montant_negatif'])
                            {{ number_format($transaction['montant'], 3, ',', ' ') }} DT
                        @else
                            -
                        @endif
                    </td>
                    <td class="{{ $transaction['solde_apres'] >= 0 ? 'solde-positif' : 'solde-negatif' }}">
                        {{ number_format($transaction['solde_apres'], 3, ',', ' ') }} DT
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
        
        <div class="footer">
            <div>Ce relevé a été généré le {{ now()->format('d/m/Y à H:i') }}</div>
            <div style="margin-top: 5px;">Document confidentiel - Usage interne</div>
        </div>
    </div>
    
    <div class="actions no-print">
        <button class="btn-print" onclick="window.print()">🖨️ Imprimer</button>
        <button class="btn-back" onclick="retour()">← Retour</button>
    </div>
    
    <script>
        function retour() {
            if (window.opener) {
                window.close();
            } else {
                window.location.href = '/clients';
            }
        }
    </script>
</body>
</html>

