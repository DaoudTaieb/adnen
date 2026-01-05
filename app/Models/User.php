<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'fonction',
        'site',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Relation avec les ventes
     */
    public function ventes()
    {
        return $this->hasMany(Vente::class);
    }

    /**
     * Relation avec les dépenses vendeur
     */
    public function depensesVendeur()
    {
        return $this->hasMany(DepenseVendeur::class);
    }

    /**
     * Relation avec les clôtures de caisse
     */
    public function cloturesCaisse()
    {
        return $this->hasMany(ClotureCaisse::class);
    }

    /**
     * Vérifier si l'utilisateur est admin
     */
    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    /**
     * Vérifier si l'utilisateur est vendeur
     */
    public function isVendeur()
    {
        return $this->role === 'vendeur';
    }
}

