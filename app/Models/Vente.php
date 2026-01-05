<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vente extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero',
        'user_id',
        'client_id',
        'montant_total',
        'remise',
        'tva_total',
        'montant_ht',
        'mode_paiement',
        'montant_especes',
        'montant_carte',
        'notes',
        'annulee',
        'annulee_par',
        'date_annulation',
    ];

    protected $casts = [
        'montant_total' => 'decimal:2',
        'remise' => 'decimal:2',
        'tva_total' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_especes' => 'decimal:2',
        'montant_carte' => 'decimal:2',
        'annulee' => 'boolean',
        'date_annulation' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function venteArticles()
    {
        return $this->hasMany(VenteArticle::class);
    }

    public function annuleePar()
    {
        return $this->belongsTo(User::class, 'annulee_par');
    }

    // Relation avec les articles via VenteArticle
    public function articles()
    {
        return $this->belongsToMany(Article::class, 'vente_articles')
            ->withPivot('quantite', 'prix_unitaire', 'remise', 'tva', 'montant_total')
            ->withTimestamps();
    }

    // Vérifier si la vente peut être annulée (pas de clôture pour cette date)
    public function peutEtreAnnulee()
    {
        $cloture = ClotureCaisse::whereDate('date', $this->created_at->toDateString())->first();
        return !$cloture;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($vente) {
            if (empty($vente->numero)) {
                $vente->numero = 'VTE-' . date('Ymd') . '-' . str_pad(static::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
