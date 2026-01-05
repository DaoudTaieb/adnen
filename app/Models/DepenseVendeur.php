<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DepenseVendeur extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'montant',
        'motif',
        'justification',
        'piece_jointe',
    ];

    protected $casts = [
        'date' => 'date',
        'montant' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Obtenir la clôture de caisse associée (via date)
    public function getClotureCaisseAttribute()
    {
        return \App\Models\ClotureCaisse::whereDate('date', $this->date)->first();
    }
}
