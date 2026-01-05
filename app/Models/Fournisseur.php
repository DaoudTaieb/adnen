<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fournisseur extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'nom',
        'contact',
        'telephone',
        'email',
        'adresse',
        'solde',
        'code_tva',
        'registre_commerce',
        'actif',
    ];

    protected $casts = [
        'solde' => 'decimal:2',
        'actif' => 'boolean',
    ];

    public function bonReceptions()
    {
        return $this->hasMany(BonReception::class);
    }

    // Calculer le solde total (somme des bons de réception non payés)
    public function getSoldeTotalAttribute()
    {
        return $this->bonReceptions()->sum('montant_total') - ($this->solde ?? 0);
    }

    // Articles fournis (via bons de réception)
    public function articlesFournis()
    {
        return Article::whereHas('bonReceptionArticles.bonReception', function($q) {
            $q->where('fournisseur_id', $this->id);
        })->distinct()->get();
    }
}
