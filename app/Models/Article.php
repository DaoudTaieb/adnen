<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'code_barre',
        'reference',
        'site',
        'designation',
        'description',
        'categorie_id',
        'sous_categorie_id',
        'prix_achat',
        'prix_vente',
        'stock_actuel',
        'stock_minimum',
        'date_depart',
        'unite',
        'tva',
        'actif',
        'image',
    ];

    protected $casts = [
        'prix_achat' => 'decimal:2',
        'prix_vente' => 'decimal:2',
        'tva' => 'decimal:2',
        'actif' => 'boolean',
        'date_depart' => 'date',
    ];

    public function categorie()
    {
        return $this->belongsTo(Categorie::class);
    }

    public function sousCategorie()
    {
        return $this->belongsTo(Categorie::class, 'sous_categorie_id');
    }

    // Accessors pour les calculs
    public function getVenTtcAttribute()
    {
        return $this->prix_vente * (1 + $this->tva / 100);
    }

    public function getAchTtcAttribute()
    {
        return $this->prix_achat * (1 + $this->tva / 100);
    }

    public function getMargeAttribute()
    {
        if ($this->prix_achat == 0) return 0;
        return (($this->prix_vente - $this->prix_achat) / $this->prix_achat) * 100;
    }

    public function getPrixAchatMoyenAttribute()
    {
        $totalAchat = $this->bonReceptionArticles()->sum('montant_total');
        $totalQuantite = $this->bonReceptionArticles()->sum('quantite');
        return $totalQuantite > 0 ? round($totalAchat / $totalQuantite, 2) : $this->prix_achat;
    }

    public function getDernierAchatHtAttribute()
    {
        $dernierBon = $this->bonReceptionArticles()
            ->orderBy('created_at', 'desc')
            ->first();
        return $dernierBon ? $dernierBon->prix_unitaire : $this->prix_achat;
    }

    public function getQuantiteVendueAttribute()
    {
        return $this->venteArticles()->sum('quantite');
    }

    public function getQuantiteAcheteeAttribute()
    {
        return $this->bonReceptionArticles()->sum('quantite');
    }

    // Accessors pour les valeurs de stock
    public function getValeurAchatHtAttribute()
    {
        return $this->stock_actuel * $this->prix_achat;
    }

    public function getStockHtAttribute()
    {
        return $this->stock_actuel * $this->prix_achat;
    }

    public function getStockTtcAttribute()
    {
        return $this->stock_actuel * $this->prix_achat * (1 + $this->tva / 100);
    }

    public function getValeurAchatTtcAttribute()
    {
        return $this->stock_actuel * $this->prix_achat * (1 + $this->tva / 100);
    }

    public function getVenteGlobaleTtcAttribute()
    {
        // Vente globale TTC = quantité vendue * prix vente TTC
        $quantiteVendue = $this->venteArticles()->sum('quantite');
        return $quantiteVendue * $this->prix_vente * (1 + $this->tva / 100);
    }

    public function venteArticles()
    {
        return $this->hasMany(VenteArticle::class);
    }

    public function bonReceptionArticles()
    {
        return $this->hasMany(BonReceptionArticle::class);
    }

    public function mouvementsStock()
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function getStockDisponibleAttribute()
    {
        return max(0, $this->stock_actuel);
    }

    public function isStockFaible()
    {
        return $this->stock_actuel <= $this->stock_minimum;
    }

    // Relation avec les ventes (via VenteArticle)
    public function ventes()
    {
        return $this->belongsToMany(Vente::class, 'vente_articles')
            ->withPivot('quantite', 'prix_unitaire', 'remise', 'tva', 'montant_total')
            ->withTimestamps();
    }

    // Relation avec les bons de réception (via BonReceptionArticle)
    public function bonReceptions()
    {
        return $this->belongsToMany(BonReception::class, 'bon_reception_articles')
            ->withPivot('quantite', 'prix_unitaire', 'montant_total')
            ->withTimestamps();
    }
}
