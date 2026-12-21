<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Administrateur extends Authenticatable
{
    protected $table = 'administrateur';
    protected $primaryKey = 'id_admin';
      // created_at / updated_at : utilisés par le dashboard du Super admin
    public $timestamps = true;

    protected $fillable = [
        'login',
        'mot_de_passe',
        'nom',
        'prenom',
        'service',
        'email',
        'actif',
    ];

    // Un nouveau compte est actif par défaut
    protected $attributes = [
        'actif' => true,
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    protected $hidden = [
        'mot_de_passe',
    ];

    // Laravel lit le mot de passe dans la colonne "mot_de_passe"
    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }

    // Nom de la colonne du mot de passe 
    public function getAuthPasswordName()
    {
        return 'mot_de_passe';
    }

    
    public function getRememberTokenName()
    {
        return '';
    }

    public function demandes()
    {
        return $this->hasMany(Demande::class, 'id_admin', 'id_admin');
    }

    public function reclamations()
    {
        return $this->hasMany(Reclamation::class, 'id_admin', 'id_admin');
    }
}