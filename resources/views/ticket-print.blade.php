<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #{{ $vente->numero }}</title>
    <style>
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
            .ticket-container {
                box-shadow: none;
                border: none;
            }
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace, Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .ticket-container {
            max-width: 300px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .ticket-header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .ticket-header h1 {
            font-size: 18px;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .ticket-header .numero {
            font-size: 14px;
            font-weight: bold;
        }
        
        .ticket-info {
            margin-bottom: 15px;
            font-size: 12px;
        }
        
        .ticket-info div {
            margin-bottom: 5px;
        }
        
        .ticket-info strong {
            display: inline-block;
            min-width: 80px;
        }
        
        .articles-section {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 15px 0;
            margin: 15px 0;
        }
        
        .article-item {
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dotted #ccc;
        }
        
        .article-item:last-child {
            border-bottom: none;
        }
        
        .article-name {
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .article-details {
            font-size: 11px;
            color: #666;
            display: flex;
            justify-content: space-between;
        }
        
        .totals-section {
            margin-top: 15px;
            font-size: 12px;
        }
        
        .total-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            padding: 3px 0;
        }
        
        .total-line.total-final {
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 8px 0;
            margin-top: 8px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .paiement-section {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed #000;
            font-size: 12px;
        }
        
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed #000;
            font-size: 10px;
            color: #666;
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
        
        .annulee {
            background: #fee;
            border: 2px solid #e74c3c;
            padding: 10px;
            text-align: center;
            color: #e74c3c;
            font-weight: bold;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="ticket-container">
        @if($vente->annulee)
        <div class="annulee">
            ⚠️ TICKET ANNULÉ
        </div>
        @endif
        
        <div class="ticket-header">
            <h1>LEXPERT</h1>
            <div class="numero">Ticket #{{ $vente->numero }}</div>
            <div style="font-size: 11px; margin-top: 5px;">
                {{ $vente->created_at->format('d/m/Y H:i:s') }}
            </div>
        </div>
        
        <div class="ticket-info">
            <div><strong>Vendeur:</strong> {{ $vente->user->name ?? 'N/A' }}</div>
            @if($vente->client)
                <div><strong>Client:</strong> {{ $vente->client->nom_complet ?? $vente->client->nom }}</div>
            @else
                <div><strong>Client:</strong> Vente au comptoir</div>
            @endif
            <div><strong>Paiement:</strong> 
                @if($vente->mode_paiement === 'especes')
                    Espèces
                @elseif($vente->mode_paiement === 'carte')
                    Carte bancaire
                @else
                    Mixte
                @endif
            </div>
        </div>
        
        <div class="articles-section">
            @foreach($vente->venteArticles as $item)
            <div class="article-item">
                <div class="article-name">{{ $item->article->designation }}</div>
                <div class="article-details">
                    <span>{{ $item->quantite }} × {{ number_format($item->prix_unitaire, 3, ',', ' ') }} DT</span>
                    <span>{{ number_format($item->montant_total, 3, ',', ' ') }} DT</span>
                </div>
                @if($item->remise > 0)
                <div style="font-size: 10px; color: #e74c3c;">
                    Remise: -{{ number_format($item->remise, 3, ',', ' ') }} DT
                </div>
                @endif
            </div>
            @endforeach
        </div>
        
        <div class="totals-section">
            <div class="total-line">
                <span>Sous-total HT:</span>
                <span>{{ number_format($vente->montant_ht, 3, ',', ' ') }} DT</span>
            </div>
            @if($vente->remise > 0)
            <div class="total-line" style="color: #e74c3c;">
                <span>Remise globale:</span>
                <span>-{{ number_format($vente->remise, 3, ',', ' ') }} DT</span>
            </div>
            @endif
            <div class="total-line">
                <span>TVA:</span>
                <span>{{ number_format($vente->tva_total, 3, ',', ' ') }} DT</span>
            </div>
            <div class="total-line total-final">
                <span>TOTAL TTC:</span>
                <span>{{ number_format($vente->montant_total, 3, ',', ' ') }} DT</span>
            </div>
        </div>
        
        @if($vente->mode_paiement === 'mixte')
        <div class="paiement-section">
            <div><strong>Espèces:</strong> {{ number_format($vente->montant_especes ?? 0, 3, ',', ' ') }} DT</div>
            <div><strong>Carte:</strong> {{ number_format($vente->montant_carte ?? 0, 3, ',', ' ') }} DT</div>
        </div>
        @endif
        
        @if($vente->notes)
        <div class="ticket-info" style="margin-top: 15px; font-size: 11px; font-style: italic;">
            <strong>Notes:</strong> {{ $vente->notes }}
        </div>
        @endif
        
        <div class="footer">
            <div>Merci de votre visite !</div>
            <div style="margin-top: 5px;">www.lexpert.com</div>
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
                window.location.href = '/tickets';
            }
        }
        
        // Auto-impression optionnelle (décommenter si nécessaire)
        // window.onload = function() {
        //     setTimeout(function() {
        //         window.print();
        //     }, 500);
        // }
    </script>
</body>
</html>

