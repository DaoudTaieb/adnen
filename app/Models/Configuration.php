<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
    use HasFactory;

    protected $fillable = [
        'cle',
        'valeur',
        'type',
        'description',
    ];

    public static function get($cle, $default = null)
    {
        $config = static::where('cle', $cle)->first();
        
        if (!$config) {
            return $default;
        }

        switch ($config->type) {
            case 'number':
                return (float) $config->valeur;
            case 'boolean':
                return filter_var($config->valeur, FILTER_VALIDATE_BOOLEAN);
            case 'json':
                return json_decode($config->valeur, true);
            default:
                return $config->valeur;
        }
    }

    public static function set($cle, $valeur, $type = 'string', $description = null)
    {
        $config = static::firstOrNew(['cle' => $cle]);
        $config->valeur = is_array($valeur) ? json_encode($valeur) : $valeur;
        $config->type = $type;
        if ($description) {
            $config->description = $description;
        }
        $config->save();
        return $config;
    }

    // Méthodes helper pour les configurations courantes
    public static function getTvaDefaut()
    {
        return static::get('tva_defaut', 20);
    }

    public static function getDevise()
    {
        return static::get('devise', 'TND');
    }

    public static function getNomMagasin()
    {
        return static::get('nom_magasin', 'LEXPERT');
    }

    public static function getAdresseMagasin()
    {
        return static::get('adresse', '');
    }

    public static function getTelephoneMagasin()
    {
        return static::get('telephone', '');
    }

    public static function getEmailMagasin()
    {
        return static::get('email', '');
    }
}
