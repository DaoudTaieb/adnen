<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BonReception extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero',
        'fournisseur_id',
        'user_id',
        'date_reception',
        'montant_total',
        'notes',
    ];

    protected $casts = [
        'date_reception' => 'date',
        'montant_total' => 'decimal:2',
    ];

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bonReceptionArticles()
    {
        return $this->hasMany(BonReceptionArticle::class);
    }

    // Relation avec les articles via BonReceptionArticle
    public function articles()
    {
        return $this->belongsToMany(Article::class, 'bon_reception_articles')
            ->withPivot('quantite', 'prix_unitaire', 'montant_total')
            ->withTimestamps();
    }

    // Relation avec les mouvements de stock générés
    public function mouvementsStock()
    {
        return MouvementStock::where('reference_type', self::class)
            ->where('reference_id', $this->id);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($bonReception) {
            if (empty($bonReception->numero)) {
                $bonReception->numero = 'BR-' . date('Ymd') . '-' . str_pad(static::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
