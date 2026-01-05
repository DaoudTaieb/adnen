<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BonReceptionArticle extends Model
{
    use HasFactory;

    protected $fillable = [
        'bon_reception_id',
        'article_id',
        'quantite',
        'prix_unitaire',
        'montant_total',
    ];

    protected $casts = [
        'prix_unitaire' => 'decimal:2',
        'montant_total' => 'decimal:2',
    ];

    public function bonReception()
    {
        return $this->belongsTo(BonReception::class);
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}
