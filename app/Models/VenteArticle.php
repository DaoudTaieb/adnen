<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VenteArticle extends Model
{
    use HasFactory;

    protected $fillable = [
        'vente_id',
        'article_id',
        'quantite',
        'prix_unitaire',
        'remise',
        'tva',
        'montant_total',
    ];

    protected $casts = [
        'prix_unitaire' => 'decimal:2',
        'remise' => 'decimal:2',
        'tva' => 'decimal:2',
        'montant_total' => 'decimal:2',
    ];

    public function vente()
    {
        return $this->belongsTo(Vente::class);
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}
