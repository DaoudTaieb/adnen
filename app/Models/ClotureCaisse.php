<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClotureCaisse extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'date_ouverture',
        'user_id',
        'font_caisse',
        'montant_theorique_especes',
        'montant_theorique_carte',
        'montant_theorique_cheque',
        'montant_theorique_cheque_cadeaux',
        'montant_theorique_ticket_resto',
        'montant_theorique_avoir',
        'montant_reel_especes',
        'montant_reel_carte',
        'montant_reel_cheque',
        'montant_reel_cheque_cadeaux',
        'montant_reel_ticket_resto',
        'montant_reel_avoir',
        'ecart_especes',
        'ecart_carte',
        'ecart_cheque',
        'ecart_cheque_cadeaux',
        'ecart_ticket_resto',
        'ecart_avoir',
        'nombre_ventes',
        'total_depenses',
        'observations',
    ];

    protected $casts = [
        'date' => 'date',
        'date_ouverture' => 'datetime',
        'font_caisse' => 'decimal:3',
        'montant_theorique_especes' => 'decimal:3',
        'montant_theorique_carte' => 'decimal:3',
        'montant_theorique_cheque' => 'decimal:3',
        'montant_theorique_cheque_cadeaux' => 'decimal:3',
        'montant_theorique_ticket_resto' => 'decimal:3',
        'montant_theorique_avoir' => 'decimal:3',
        'montant_reel_especes' => 'decimal:3',
        'montant_reel_carte' => 'decimal:3',
        'montant_reel_cheque' => 'decimal:3',
        'montant_reel_cheque_cadeaux' => 'decimal:3',
        'montant_reel_ticket_resto' => 'decimal:3',
        'montant_reel_avoir' => 'decimal:3',
        'ecart_especes' => 'decimal:3',
        'ecart_carte' => 'decimal:3',
        'ecart_cheque' => 'decimal:3',
        'ecart_cheque_cadeaux' => 'decimal:3',
        'ecart_ticket_resto' => 'decimal:3',
        'ecart_avoir' => 'decimal:3',
        'total_depenses' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Obtenir les ventes de la journée (via date)
    public function getVentesAttribute()
    {
        return \App\Models\Vente::whereDate('created_at', $this->date)
            ->where('annulee', false)
            ->get();
    }

    // Obtenir les dépenses de la journée (via date)
    public function getDepensesAttribute()
    {
        return \App\Models\DepenseVendeur::whereDate('date', $this->date)->get();
    }
}
