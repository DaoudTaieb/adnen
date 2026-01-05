<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'nom',
        'raison_social',
        'prenom',
        'telephone',
        'fax',
        'email',
        'adresse',
        'ville',
        'adresse_facturation',
        'adresse_livraison',
        'solde',
        'en_cours',
        'solde_dep',
        'tarif',
        'famille',
        'bloquer',
        'pourcentage_rcm',
        'fidelite',
        'cumul_fidelite',
        'code_tva',
        'date_sd',
        'registre_commerce',
        'actif',
    ];

    protected $casts = [
        'solde' => 'decimal:2',
        'en_cours' => 'decimal:2',
        'solde_dep' => 'decimal:2',
        'pourcentage_rcm' => 'decimal:2',
        'fidelite' => 'integer',
        'cumul_fidelite' => 'integer',
        'bloquer' => 'boolean',
        'actif' => 'boolean',
        'date_sd' => 'date',
    ];

    public function ventes()
    {
        return $this->hasMany(Vente::class);
    }

    public function paiements()
    {
        return $this->hasMany(PaiementClient::class);
    }

    public function getNomCompletAttribute()
    {
        return trim($this->nom . ' ' . $this->prenom);
    }

    // Calculer le solde total (ventes - paiements)
    public function getSoldeTotalAttribute()
    {
        $totalVentes = $this->ventes()->where('annulee', false)->sum('montant_total');
        $totalPaiements = $this->paiements()->sum('montant');
        return $totalVentes - $totalPaiements;
    }
}
