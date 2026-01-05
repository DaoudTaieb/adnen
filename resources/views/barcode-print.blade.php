<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Code-barres - {{ $article->designation }}</title>
    <style>
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
            .barcode-container {
                page-break-inside: avoid;
            }
        }
        
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        
        .print-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .barcode-container {
            text-align: center;
            padding: 20px;
            border: 2px dashed #ddd;
            border-radius: 10px;
            margin: 20px 0;
        }
        
        .article-info {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .article-info h2 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 24px;
        }
        
        .article-info p {
            margin: 5px 0;
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .barcode-wrapper {
            margin: 20px 0;
            min-height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .barcode-image {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        
        .code-barre-text {
            font-family: 'Courier New', monospace;
            font-size: 18px;
            font-weight: bold;
            margin-top: 15px;
            letter-spacing: 2px;
        }
        
        .actions {
            text-align: center;
            margin-top: 30px;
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
        
        .price-info {
            margin-top: 15px;
            padding: 10px;
            background: #ecf0f1;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .price-info strong {
            color: #27ae60;
        }
        
        .loading {
            color: #7f8c8d;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="print-container">
        <div class="article-info">
            <h2>{{ $article->designation }}</h2>
            <p><strong>Code:</strong> {{ $article->code }}</p>
            @if($article->categorie)
                <p><strong>Catégorie:</strong> {{ $article->categorie->nom }}</p>
            @endif
        </div>
        
        <div class="barcode-container">
            <div class="barcode-wrapper">
                @php
                    $codeBarre = $article->code_barre;
                    // Utiliser l'API Barcode.tec pour générer le code-barres
                    // Format: https://barcode.tec-it.com/barcode.ashx?data=CODE&code=Code128&translate=esc
                    $barcodeUrl = "https://barcode.tec-it.com/barcode.ashx?data=" . urlencode($codeBarre) . "&code=Code128&dpi=96&dataseparator=";
                @endphp
                <img 
                    id="barcode-img" 
                    src="{{ $barcodeUrl }}" 
                    alt="Code-barres {{ $codeBarre }}"
                    class="barcode-image"
                    onerror="this.onerror=null; genererCodeBarreSVG();"
                />
                <div id="barcode-svg-container" style="display: none;"></div>
            </div>
            <div class="code-barre-text">{{ $article->code_barre }}</div>
        </div>
        
        <div class="price-info">
            <strong>Prix de vente:</strong> {{ number_format($article->prix_vente, 3, ',', ' ') }} DT
        </div>
        
        <div class="actions no-print">
            <button class="btn-print" onclick="window.print()">🖨️ Imprimer</button>
            <button class="btn-back" onclick="retour()">← Retour</button>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <script>
        // Fonction de fallback pour générer le code-barres en SVG si l'image ne charge pas
        function genererCodeBarreSVG() {
            const codeBarre = "{{ $article->code_barre }}";
            const container = document.getElementById('barcode-svg-container');
            const img = document.getElementById('barcode-img');
            
            if (typeof JsBarcode === 'undefined') {
                // Si JsBarcode n'est pas disponible, afficher un message
                container.innerHTML = '<div style="color: red; padding: 20px;">Erreur: Impossible de charger le code-barres</div>';
                container.style.display = 'block';
                img.style.display = 'none';
                return;
            }
            
            try {
                // Créer un SVG
                container.innerHTML = '<svg id="barcode-svg"></svg>';
                container.style.display = 'block';
                img.style.display = 'none';
                
                // Générer le code-barres
                JsBarcode("#barcode-svg", codeBarre, {
                    format: "CODE128",
                    width: 2,
                    height: 100,
                    displayValue: true,
                    fontSize: 16,
                    textMargin: 5,
                    margin: 15,
                    background: "#ffffff",
                    lineColor: "#000000"
                });
            } catch (error) {
                console.error("Erreur génération SVG:", error);
                container.innerHTML = '<div style="color: red; padding: 20px;">Erreur de génération: ' + error.message + '</div>';
            }
        }
        
        // Fonction pour retourner à la page précédente ou fermer la fenêtre
        function retour() {
            // Si la fenêtre a été ouverte dans un nouvel onglet, essayer de la fermer
            if (window.opener) {
                window.close();
            } else {
                // Sinon, rediriger vers la page des articles
                window.location.href = '/articles';
            }
        }
        
        // Vérifier si l'image a chargé après 2 secondes
        window.addEventListener('load', function() {
            setTimeout(function() {
                const img = document.getElementById('barcode-img');
                if (img && (!img.complete || img.naturalHeight === 0)) {
                    console.log("L'image n'a pas chargé, utilisation du fallback SVG");
                    genererCodeBarreSVG();
                }
            }, 2000);
        });
    </script>
</body>
</html>
